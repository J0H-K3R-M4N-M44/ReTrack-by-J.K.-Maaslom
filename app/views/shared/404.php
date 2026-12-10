<?php use App\Core\Helpers; ?>
<div class="text-center py-5">
    <h1 class="display-4 fw-bold text-secondary">404</h1>
    <p class="lead">The page you are looking for could not be found.</p>
    <a href="<?= Helpers::e(Helpers::url('/')) ?>" class="btn btn-primary">Return to Homepage</a>
</div>
