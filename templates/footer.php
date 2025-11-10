    <!-- Main Footer -->
    <footer class="bg-gradient-to-br from-white via-blue-50 to-slate-50 text-slate-800 mt-auto border-t border-slate-200">
        <!-- Wave SVG Decoration -->
        <div class="relative">
            <svg class="w-full h-16 text-white" viewBox="0 0 1440 120" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                <path d="M0,64L48,69.3C96,75,192,85,288,80C384,75,480,53,576,48C672,43,768,53,864,58.7C960,64,1056,64,1152,58.7C1248,53,1344,43,1392,37.3L1440,32L1440,0L1392,0C1344,0,1248,0,1152,0C1056,0,960,0,864,0C768,0,672,0,576,0C480,0,384,0,288,0C192,0,96,0,48,0L0,0Z" fill="currentColor"/>
            </svg>
        </div>
        
        <div class="container mx-auto px-4 py-12">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-8">
                <!-- Brand Column -->
                <div class="lg:col-span-1">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-14 h-14 bg-gradient-to-br from-primary to-blue-400 rounded-xl flex items-center justify-center shadow-md">
                            <img src="<?php echo SITE_URL; ?>/assets/img/logo.png?v=<?php echo time(); ?>" alt="<?php echo SITE_NAME; ?> Logo" class="w-12 h-12 object-contain">
                        </div>
                        <h3 class="font-bold text-2xl bg-gradient-to-r from-primary to-blue-600 bg-clip-text text-transparent"><?php echo SITE_NAME; ?></h3>
                    </div>
                    <p class="text-slate-600 text-sm leading-relaxed mb-4">
                        Making a difference through donations and volunteering. Join our community of changemakers today.
                    </p>
                    <div class="flex gap-3">
                        <a href="https://www.facebook.com/VirlanieFAITH" target="_blank" rel="noopener noreferrer" class="w-10 h-10 bg-blue-100 hover:bg-blue-600 text-blue-600 hover:text-white rounded-lg flex items-center justify-center transition-all hover:scale-110 hover:shadow-lg hover:shadow-blue-600/30">
                            <i class="fa-brands fa-facebook-f"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Quick Links Column -->
                <div>
                    <h4 class="font-bold text-lg mb-4 flex items-center gap-2 text-slate-800">
                        <span class="w-1 h-6 bg-primary rounded-full"></span>
                        Quick Links
                    </h4>
                    <ul class="space-y-3">
                        <li>
                            <a href="<?php echo SITE_URL; ?>/landing/index.php" class="text-slate-600 hover:text-primary transition-colors flex items-center gap-2 group">
                                <i class="fa-solid fa-chevron-right text-xs group-hover:translate-x-1 transition-transform"></i>
                                <span>Home</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo SITE_URL; ?>/landing/about.php" class="text-slate-600 hover:text-primary transition-colors flex items-center gap-2 group">
                                <i class="fa-solid fa-chevron-right text-xs group-hover:translate-x-1 transition-transform"></i>
                                <span>About Us</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo SITE_URL; ?>/landing/index.php#events" class="text-slate-600 hover:text-primary transition-colors flex items-center gap-2 group">
                                <i class="fa-solid fa-chevron-right text-xs group-hover:translate-x-1 transition-transform"></i>
                                <span>Events</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo SITE_URL; ?>/landing/index.php#updates" class="text-slate-600 hover:text-primary transition-colors flex items-center gap-2 group">
                                <i class="fa-solid fa-chevron-right text-xs group-hover:translate-x-1 transition-transform"></i>
                                <span>News & Updates</span>
                            </a>
                        </li>
                    </ul>
                </div>
                
                <!-- Get Involved Column -->
                <div>
                    <h4 class="font-bold text-lg mb-4 flex items-center gap-2 text-slate-800">
                        <span class="w-1 h-6 bg-success rounded-full"></span>
                        Get Involved
                    </h4>
                    <ul class="space-y-3">
                        <li>
                            <a href="<?php echo SITE_URL; ?>/user/donate.php" class="text-slate-600 hover:text-success transition-colors flex items-center gap-2 group">
                                <i class="fa-solid fa-hand-holding-heart text-xs group-hover:scale-110 transition-transform"></i>
                                <span>Make a Donation</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo SITE_URL; ?>/user/volunteer.php" class="text-slate-600 hover:text-success transition-colors flex items-center gap-2 group">
                                <i class="fa-solid fa-users text-xs group-hover:scale-110 transition-transform"></i>
                                <span>Volunteer With Us</span>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo SITE_URL; ?>/user/auth/signup.php" class="text-slate-600 hover:text-success transition-colors flex items-center gap-2 group">
                                <i class="fa-solid fa-user-plus text-xs group-hover:scale-110 transition-transform"></i>
                                <span>Join Community</span>
                            </a>
                        </li>
                    </ul>
                </div>
                
                <!-- Contact & Newsletter Column -->
                <div>
                    <h4 class="font-bold text-lg mb-4 flex items-center gap-2 text-slate-800">
                        <span class="w-1 h-6 bg-accent rounded-full"></span>
                        Stay Connected
                    </h4>
                    <div class="space-y-3 mb-4">
                        <div class="flex items-start gap-3 text-slate-600">
                            <i class="fa-solid fa-location-dot text-accent mt-1"></i>
                            <span class="text-sm">Philippines</span>
                        </div>
                        <div class="flex items-start gap-3 text-slate-600">
                            <i class="fa-solid fa-envelope text-accent mt-1"></i>
                            <span class="text-sm">commvirlaniefaith@gmail.com</span>
                        </div>
                        <div class="flex items-start gap-3 text-slate-600">
                            <i class="fa-solid fa-phone text-accent mt-1"></i>
                            <span class="text-sm">09772648523</span>
                        </div>
                    </div>
                    
                    <!-- Newsletter -->
                    <div class="mt-4">
                        <p class="text-sm text-slate-600 mb-3">Subscribe to our newsletter</p>
                        <div class="flex gap-2">
                            <input type="email" placeholder="Your email" class="flex-1 px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                            <button class="px-4 py-2 bg-primary hover:bg-blue-600 text-white rounded-lg transition-colors">
                                <i class="fa-solid fa-paper-plane"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Divider -->
            <div class="border-t border-slate-300 my-8"></div>
            
            <!-- Bottom Bar -->
            <div class="flex flex-col md:flex-row justify-between items-center gap-4">
                <div class="text-slate-600 text-sm text-center md:text-left">
                    <p>&copy; 2025 VirSprout. All rights reserved. | Developed by <span class="font-semibold text-primary">4MULA</span></p>
                </div>
                <div class="flex flex-wrap justify-center gap-6 text-sm">
                    <a href="<?php echo SITE_URL; ?>/landing/privacy.php" class="text-slate-600 hover:text-primary transition-colors">Privacy Policy</a>
                    <a href="<?php echo SITE_URL; ?>/landing/terms.php" class="text-slate-600 hover:text-primary transition-colors">Terms of Service</a>
                    <a href="<?php echo SITE_URL; ?>/landing/cookies.php" class="text-slate-600 hover:text-primary transition-colors">Cookie Policy</a>
                </div>
            </div>
            
            <!-- Made with love badge -->
            <div class="mt-6 text-center">
                <p class="text-slate-500 text-xs flex items-center justify-center gap-2">
                    Made with <i class="fa-solid fa-heart text-red-500 animate-pulse"></i> for a better Philippines
                </p>
            </div>
        </div>
    </footer>
    
    <!-- Scroll to Top Button -->
    <button id="scrollToTop" class="fixed bottom-8 right-8 w-12 h-12 bg-primary text-white rounded-full shadow-lg hover:bg-blue-600 transition-all opacity-0 pointer-events-none hover:scale-110 z-50">
        <i class="fa-solid fa-arrow-up"></i>
    </button>
    
    <script>
        // Scroll to top functionality
        const scrollBtn = document.getElementById('scrollToTop');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 300) {
                scrollBtn.classList.remove('opacity-0', 'pointer-events-none');
            } else {
                scrollBtn.classList.add('opacity-0', 'pointer-events-none');
            }
        });
        
        scrollBtn.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    </script>
    
    <script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
</body>
</html>
