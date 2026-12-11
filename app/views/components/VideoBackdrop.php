<?php
/**
 * Atmospheric darkened workshop video backdrop with reduced-motion fallback.
 */
use App\Core\Helpers;
?>
<video class="rt-bg-video" autoplay muted loop playsinline preload="metadata"
       poster="<?= Helpers::e(Helpers::url('/assets/img/hero-workshop.jpg')) ?>" aria-hidden="true">
    <source src="<?= Helpers::e(Helpers::url('/assets/media/login-bg.mp4')) ?>" type="video/mp4">
</video>
<img class="rt-bg-poster" src="<?= Helpers::e(Helpers::url('/assets/img/hero-workshop.jpg')) ?>" alt="" aria-hidden="true">
<div class="rt-video-overlay" aria-hidden="true"></div>
