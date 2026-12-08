<aside class="main-sidebar sidebar-dark-primary elevation-2">
    <a href="<?= base_url('dashboard') ?>" class="brand-link">
        <img src="<?= base_url('assets/images/Karisma.png') ?>" alt="Karisma Logo" class="brand-image img-circle elevation-3" style="width: 50px; height: 30px; opacity: .8">
        <span class="brand-text font-weight-light">Halo, <?= html_escape((string) $this->session->userdata('nama')) ?></span>
    </a>
    <div class="sidebar">
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" role="menu">
                <li class="nav-item">
                    <a href="<?= base_url('dashboard') ?>" class="nav-link">
                        <i class="nav-icon fas fa-home"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
</aside>
