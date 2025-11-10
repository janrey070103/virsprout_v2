<nav class="bg-white shadow-md">
    <div class="container mx-auto flex justify-between p-4 items-center">
        <a href="<?php echo SITE_URL; ?>/landing/index.php" class="flex items-center gap-3">
            <img src="<?php echo SITE_URL; ?>/assets/img/logo.png?v=<?php echo time(); ?>" alt="<?php echo SITE_NAME; ?> Logo" class="h-14 w-auto">
            <span class="text-primary font-bold text-xl hidden sm:inline"><?php echo SITE_NAME; ?></span>
        </a>
        <div class="hidden md:flex space-x-6 items-center">
            <a href="<?php echo SITE_URL; ?>/landing/index.php" class="text-slate-700 hover:text-primary transition">Home</a>
            <a href="<?php echo SITE_URL; ?>/landing/index.php#events" class="text-slate-700 hover:text-primary transition">Events</a>
            <a href="<?php echo SITE_URL; ?>/landing/index.php#updates" class="text-slate-700 hover:text-primary transition">Updates</a>
            <a href="<?php echo SITE_URL; ?>/landing/about.php" class="text-slate-700 hover:text-primary transition">About</a>
            <a href="<?php echo SITE_URL; ?>/landing/contact.php" class="text-slate-700 hover:text-primary transition">Contact</a>
            <a href="<?php echo SITE_URL; ?>/user/auth/login.php" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">Login</a>
            <a href="<?php echo SITE_URL; ?>/user/auth/signup.php" class="bg-success text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">Sign Up</a>
        </div>
        <!-- Mobile menu button -->
        <button id="mobile-menu-btn" class="md:hidden text-slate-700">
            <i class="fa-solid fa-bars text-2xl"></i>
        </button>
    </div>
    <!-- Mobile menu -->
    <div id="mobile-menu" class="hidden md:hidden bg-white border-t">
        <div class="flex flex-col space-y-2 p-4">
            <a href="<?php echo SITE_URL; ?>/landing/index.php" class="text-slate-700 hover:text-primary py-2">Home</a>
            <a href="<?php echo SITE_URL; ?>/landing/index.php#events" class="text-slate-700 hover:text-primary py-2">Events</a>
            <a href="<?php echo SITE_URL; ?>/landing/index.php#updates" class="text-slate-700 hover:text-primary py-2">Updates</a>
            <a href="<?php echo SITE_URL; ?>/landing/about.php" class="text-slate-700 hover:text-primary py-2">About</a>
            <a href="<?php echo SITE_URL; ?>/landing/contact.php" class="text-slate-700 hover:text-primary py-2">Contact</a>
            <a href="<?php echo SITE_URL; ?>/user/auth/login.php" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 text-center">Login</a>
            <a href="<?php echo SITE_URL; ?>/user/auth/signup.php" class="bg-success text-white px-4 py-2 rounded-lg hover:bg-green-700 text-center">Sign Up</a>
        </div>
    </div>
</nav>

<script>
// Mobile menu toggle
document.addEventListener('DOMContentLoaded', function() {
    const menuBtn = document.getElementById('mobile-menu-btn');
    const mobileMenu = document.getElementById('mobile-menu');
    
    if (menuBtn) {
        menuBtn.addEventListener('click', function() {
            mobileMenu.classList.toggle('hidden');
        });
    }
});
</script>
