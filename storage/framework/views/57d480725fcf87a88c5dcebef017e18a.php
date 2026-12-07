<!DOCTYPE html>
<html lang="id" class="public-view-75">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo $__env->yieldContent('meta_description', 'SobatMedis — Platform Pembelajaran Medis Online'); ?>">
    <link rel="icon" type="image/png" href="<?php echo e(asset('images/logo.png')); ?>">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'Beranda'); ?> — SobatMedis</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700&family=Manrope:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(asset('css/app.css')); ?>?v=75">
</head>
<body>
    
    <header class="topnav" id="topnav">
        <div class="container d-flex justify-between align-center">
            <a href="<?php echo e(url('/')); ?>" class="topnav-brand">
                <?php echo $__env->make('components.logo', ['size' => 56], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <span>SobatMedis</span>
            </a>

            
            <nav class="topnav-links" id="topnav-links">
                <a href="<?php echo e(url('/')); ?>" class="<?php echo e(request()->is('/') ? 'active' : ''); ?>">Beranda</a>
                <a href="<?php echo e(url('/info')); ?>" class="<?php echo e(request()->is('info') ? 'active' : ''); ?>">Info</a>
                <a href="<?php echo e(url('/bantuan')); ?>" class="<?php echo e(request()->is('bantuan') ? 'active' : ''); ?>">Pusat Bantuan</a>
            </nav>

            <div class="topnav-actions">
                <?php if(auth()->guard()->check()): ?>
                    <?php $role = auth()->user()->role; ?>
                    <a href="<?php echo e(url("/{$role}/dashboard")); ?>" class="btn btn-ghost btn-sm"><?php echo e(auth()->user()->nama); ?></a>
                    <form method="POST" action="<?php echo e(url('/logout')); ?>" style="display:inline;">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="btn btn-outline btn-sm">Logout</button>
                    </form>
                <?php else: ?>
                    <a href="<?php echo e(url('/login')); ?>" class="btn btn-primary btn-sm" id="btn-login">Login</a>
                <?php endif; ?>

                
                <button class="topnav-hamburger" id="topnav-hamburger" aria-label="Buka menu" aria-expanded="false">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </header>

    
    <div class="topnav-mobile-menu" id="topnav-mobile-menu">
        <nav class="topnav-mobile-links">
            <a href="<?php echo e(url('/')); ?>" class="<?php echo e(request()->is('/') ? 'active' : ''); ?>">Beranda</a>
            <a href="<?php echo e(url('/info')); ?>" class="<?php echo e(request()->is('info') ? 'active' : ''); ?>">Info</a>
            <a href="<?php echo e(url('/bantuan')); ?>" class="<?php echo e(request()->is('bantuan') ? 'active' : ''); ?>">Pusat Bantuan</a>
        </nav>
    </div>

    
    <?php if(session('success')): ?>
        <div class="alert alert-success"><?php echo e(session('success')); ?></div>
    <?php endif; ?>
    <?php if(session('error')): ?>
        <div class="alert alert-error"><?php echo e(session('error')); ?></div>
    <?php endif; ?>
    <?php if($errors->any()): ?>
        <div class="alert alert-error">
            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div><?php echo e($error); ?></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>

    
    <main>
        <?php echo $__env->yieldContent('content'); ?>
    </main>

    
    <footer class="footer">
        <div class="container text-center">
            <p>© <?php echo e(date('Y')); ?> SobatMedis. All rights reserved.</p>
        </div>
    </footer>

    <script src="<?php echo e(asset('js/app.js')); ?>"></script>
    <?php echo $__env->yieldPushContent('scripts'); ?>

    <script>
        // Hamburger toggle
        (function() {
            var hamburger = document.getElementById('topnav-hamburger');
            var mobileMenu = document.getElementById('topnav-mobile-menu');
            if (!hamburger || !mobileMenu) return;

            hamburger.addEventListener('click', function () {
                var isOpen = mobileMenu.classList.toggle('open');
                hamburger.classList.toggle('open', isOpen);
                hamburger.setAttribute('aria-expanded', String(isOpen));
            });

            // Tutup saat klik link
            mobileMenu.querySelectorAll('a').forEach(function(link) {
                link.addEventListener('click', function() {
                    mobileMenu.classList.remove('open');
                    hamburger.classList.remove('open');
                    hamburger.setAttribute('aria-expanded', 'false');
                });
            });
        })();
    </script>
</body>
</html>
<?php /**PATH C:\laragon\www\AplikasiSobatMedis\resources\views/layouts/app.blade.php ENDPATH**/ ?>