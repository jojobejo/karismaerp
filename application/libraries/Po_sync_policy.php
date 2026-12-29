<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Po_sync_blocked extends RuntimeException {}

class Po_sync_transport_error extends RuntimeException
{
    public function retryable()
    {
        return $this->getCode() === 0 || in_array($this->getCode(), [408,425,429], true) || $this->getCode() >= 500;
    }
}

class Po_sync_policy
{
    private $source;
    private $minimumId;

    public function __construct($source, $minimumId)
    {
        $this->source = trim((string) $source);
        $this->minimumId = self::positiveId($minimumId);
        if ($this->source === '' || strlen($this->source) > 32 || $this->minimumId === null) {
            throw new RuntimeException('Isi namespace dan batas ID sumber positif sebelum mengaktifkan sinkronisasi PO.');
        }
    }

    public static function positiveId($value)
    {
        if (!is_scalar($value) || !preg_match('/^[0-9]+$/D', (string) $value)) return null;
        $text = ltrim((string) $value, '0');
        if ($text === '' || strlen($text) > strlen((string) PHP_INT_MAX)
            || (strlen($text) === strlen((string) PHP_INT_MAX) && strcmp($text, (string) PHP_INT_MAX) > 0)) return null;
        return (int) $text;
    }

    public function includes($sourceId)
    {
        $id = self::positiveId($sourceId);
        if ($id === null) throw new Po_sync_blocked('ID sumber PO harus bilangan bulat positif.');
        return $id >= $this->minimumId;
    }

    public function signature()
    {
        return hash('sha256', json_encode(['phase'=>1, 'source'=>$this->source, 'minimum_id'=>$this->minimumId]));
    }

    public function status(array $header)
    {
        $status = strtoupper(trim((string) ($header['status'] ?? '')));
        if ($status === 'DONE' && in_array(trim((string) ($header['acc_with'] ?? '')), ['', '0'], true)) return 'UNAPPROVED';
        return $status;
    }

    public function validateDetails(array $document)
    {
        if (empty($document['details']) || !is_array($document['details'])) throw new Po_sync_blocked('PO DONE harus memiliki detail.');
        $seen = [];
        foreach ($document['details'] as $detail) {
            if (!is_array($detail)) throw new Po_sync_blocked('Format detail PO tidak valid.');
            $id = self::positiveId($detail['id_det_po'] ?? null);
            if ($id === null || isset($seen[$id]) || ($detail['kd_po'] ?? '') !== $document['header']['kd_po']
                || trim((string) ($detail['kd_barang'] ?? '')) === '' || trim((string) ($detail['satuan'] ?? '')) === '') {
                throw new Po_sync_blocked('Identitas, barang atau satuan detail tidak valid/ganda.');
            }
            $seen[$id] = true;
            foreach (['qty','hrg_satuan','hrg_total'] as $field) {
                $value = $detail[$field] ?? null;
                if (!is_scalar($value) || !is_numeric($value) || !is_finite((float) $value)
                    || (float) $value < 0 || ($field === 'qty' && (float) $value <= 0)) {
                    throw new Po_sync_blocked('Angka detail tidak valid: '.$field.'.');
                }
            }
            foreach ($detail as $field=>$value) {
                if (preg_match('/^(qty_kecil|isi|kemasan|hrg_.*|harga_.*|nominal_diskon|diskon_satuan_kecil|total_harga_setelah_diskon)$/D', $field)
                    && $value !== null && (!is_scalar($value) || !is_numeric($value) || !is_finite((float) $value) || (float) $value < 0)) {
                    throw new Po_sync_blocked('Angka detail tidak valid: '.$field.'.');
                }
            }
        }
        if (!isset($document['discounts']) || !is_array($document['discounts'])) throw new Po_sync_blocked('Format diskon PO tidak valid.');
        foreach ($document['discounts'] as $discount) {
            if (!is_array($discount) || !isset($discount['nominal']) || !is_numeric($discount['nominal'])
                || !is_finite((float) $discount['nominal']) || (float) $discount['nominal'] < 0) throw new Po_sync_blocked('Nominal diskon PO tidak valid.');
        }
        if (!isset($document['header']['tax']) || !is_numeric($document['header']['tax'])
            || !is_finite((float) $document['header']['tax']) || (float) $document['header']['tax'] < 0 || (float) $document['header']['tax'] > 100) {
            throw new Po_sync_blocked('Persentase pajak PO tidak valid.');
        }
    }

    public static function requestUrl($url, array $parameters)
    {
        $parts = parse_url((string) $url);
        $endpoint = isset($parts['path']) ? basename(rtrim($parts['path'], '/')) : '';
        if (!$parts || !isset($parts['scheme'], $parts['host']) || !in_array($parts['scheme'], ['http','https'], true)
            || isset($parts['user']) || isset($parts['pass']) || !in_array($endpoint, ['get_data_pre_po_erp','get_po'], true)) {
            throw new RuntimeException('Gunakan endpoint seluruh status get_data_pre_po_erp atau get_po untuk sinkronisasi PO.');
        }
        $query = [];
        parse_str($parts['query'] ?? '', $query);
        foreach (array_keys($query) as $key) {
            if (!in_array($key, ['format','cursor','limit','upper_id'], true)) throw new RuntimeException('Parameter URL sumber PO tidak didukung.');
        }
        $base = preg_split('/[?#]/', $url, 2)[0];
        return $base.'?'.http_build_query($parameters);
    }

    public static function validatePagination(array $page, $cursor, $upper)
    {
        foreach (['next_cursor','upper_id'] as $field) {
            if (!isset($page[$field]) || !is_scalar($page[$field]) || !ctype_digit((string)$page[$field])
                || strlen((string)$page[$field])>strlen((string)PHP_INT_MAX)
                || (strlen((string)$page[$field])===strlen((string)PHP_INT_MAX) && strcmp((string)$page[$field],(string)PHP_INT_MAX)>0)) {
                throw new RuntimeException('Metadata pagination sumber tidak valid.');
            }
        }
        if (!isset($page['data'],$page['has_more']) || !is_array($page['data']) || !is_bool($page['has_more'])
            || (int)$page['next_cursor'] < $cursor || (int)$page['next_cursor'] > (int)$page['upper_id']
            || ($upper !== null && (int)$page['upper_id'] !== (int)$upper)
            || ($page['has_more'] && (int)$page['next_cursor'] <= $cursor)) {
            throw new RuntimeException('Batas atau cursor sumber berubah/tidak bergerak.');
        }
        foreach ($page['data'] as $document) {
            $id=is_array($document) ? self::positiveId($document['header']['id_po']??null) : null;
            if ($id===null || $id <= $cursor || $id > (int)$page['next_cursor']) throw new RuntimeException('Identitas PO di luar halaman sumber.');
        }
    }

    // Pembulatan desimal berbasis string menjaga skala penyimpanan tanpa konversi float.
    public static function decimal($value, $scale)
    {
        $text = (string) $value;
        if (!preg_match('/^([+-]?)([0-9]+)(?:\.([0-9]*))?$/D', $text, $m)) {
            if (!is_numeric($value) || !is_finite((float) $value)) throw new Po_sync_blocked('Nilai desimal tidak valid.');
            $text = sprintf('%.14F', (float) $value);
            preg_match('/^([+-]?)([0-9]+)(?:\.([0-9]*))?$/D', $text, $m);
        }
        $negative = $m[1] === '-';
        $integer = ltrim($m[2], '0') ?: '0';
        $fraction = str_pad($m[3] ?? '', $scale + 1, '0');
        $digits = $integer.substr($fraction, 0, $scale);
        if ((int) $fraction[$scale] >= 5) {
            for ($i = strlen($digits)-1; $i >= 0; $i--) {
                if ($digits[$i] !== '9') { $digits[$i] = (string) ((int) $digits[$i]+1); break; }
                $digits[$i] = '0';
            }
            if ($i < 0) $digits = '1'.$digits;
        }
        $zero = trim($digits, '0') === '';
        return ($negative && !$zero ? '-' : '').($scale ? substr($digits, 0, -$scale).'.'.substr($digits, -$scale) : $digits);
    }
}
