<?php
// Contact Page
require_once '../includes/config.php';

include '../templates/header.php';
include '../templates/nav_public.php';
?>

<div class="container mx-auto px-4 py-12">
    <div class="max-w-2xl mx-auto">
        <h1 class="text-4xl font-bold text-slate-800 mb-6 text-center">
            <i class="fa-solid fa-envelope text-primary"></i> Contact Us
        </h1>
        <div class="bg-white rounded-lg shadow-md p-8">
            <form method="POST" action="" class="space-y-6">
                <div>
                    <label class="block text-slate-700 font-medium mb-2">Your Name</label>
                    <input type="text" 
                           name="name" 
                           placeholder="Enter your name" 
                           required
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-slate-700 font-medium mb-2">Your Email</label>
                    <input type="email" 
                           name="email" 
                           placeholder="Enter your email" 
                           required
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-slate-700 font-medium mb-2">Your Message</label>
                    <textarea name="message" 
                              rows="5"
                              placeholder="Enter your message" 
                              required
                              class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"></textarea>
                </div>
                
                <button type="submit" 
                        class="w-full bg-primary text-white py-3 rounded-lg hover:bg-blue-700 transition font-semibold shadow-md">
                    <i class="fa-solid fa-paper-plane"></i> Send Message
                </button>
            </form>
        </div>
    </div>
</div>

<?php include '../templates/footer.php'; ?>
