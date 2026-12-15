<?php
/**
 * Atmospheric darkened workshop video backdrop with reduced-motion fallback.
 */
use App\Core\Helpers;
?>
<video class="rt-bg-video" autoplay muted loop playsinline preload="metadata"
       poster="<?= Helpers::e(Helpers::url('/assets/img/hero-workshop.webp')) ?>" aria-hidden="true">
    <source media="(min-width: 769px) and (prefers-reduced-motion: no-preference)" src="<?= Helpers::e(Helpers::url('/assets/media/login-bg.mp4')) ?>" type="video/mp4">
</video>
<img class="rt-bg-poster" src="<?= Helpers::e(Helpers::url('/assets/img/hero-workshop.webp')) ?>" alt="" aria-hidden="true">
<div class="rt-video-overlay" aria-hidden="true"></div>
