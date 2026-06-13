<?php
// About Page - Virlanie FAITH History & Achievements
require_once '../includes/config.php';

include '../templates/header.php';
include '../templates/nav_public.php';
?>

<!-- Hero Section -->
<section class="bg-gradient-to-r from-primary to-blue-600 text-white py-16">
    <div class="container mx-auto px-4 text-center">
        <h1 class="text-5xl font-bold mb-4">About Virlanie FAITH, Inc.</h1>
        <p class="text-xl text-blue-100">Transcending Hope. Transforming Lives.</p>
    </div>
</section>

<!-- Our Story Section -->
<section class="py-16 bg-white">
    <div class="container mx-auto px-4">
        <div class="max-w-5xl mx-auto">
            <div class="text-center mb-12">
                <h2 class="text-4xl font-bold text-slate-800 mb-4">
                    <i class="fa-solid fa-book-open text-primary"></i> Our Story
                </h2>
                <div class="w-24 h-1 bg-gradient-to-r from-primary to-success mx-auto rounded-full"></div>
            </div>
            
            <div class="bg-gradient-to-br from-blue-50 to-white rounded-2xl shadow-lg p-8 mb-12">
                <div class="flex items-start gap-4 mb-6">
                    <div class="w-16 h-16 bg-gradient-to-br from-primary to-blue-400 rounded-full flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-heart text-white text-2xl"></i>
                    </div>
                    <div>
                        <h3 class="text-2xl font-bold text-slate-800 mb-3">Founded with Compassion</h3>
                        <p class="text-slate-700 text-lg leading-relaxed">
                            In <strong>1992</strong>, Dominique Lemay witnessed children sleeping on the streets of Manila. 
                            This heartbreaking sight sparked a compassionate response that would change countless lives. 
                            What began as a small shelter for abandoned infants has grown into a comprehensive child welfare 
                            organization serving <strong>hundreds of children annually</strong>.
                        </p>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl p-6 border-l-4 border-success">
                    <p class="text-slate-700 text-lg leading-relaxed">
                        Over <strong class="text-success">three decades</strong>, Virlanie FAITH has evolved from providing 
                        basic shelter to offering holistic programs that address every aspect of a child's development—from 
                        education and healthcare to vocational training and independent living skills.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Programs & Services Section -->
<section class="py-16 bg-gradient-to-br from-slate-50 to-blue-50">
    <div class="container mx-auto px-4">
        <div class="max-w-6xl mx-auto">
            <div class="text-center mb-12">
                <h2 class="text-4xl font-bold text-slate-800 mb-4">
                    <i class="fa-solid fa-hands-holding-child text-success"></i> Our Programs
                </h2>
                <p class="text-slate-600 text-lg">Comprehensive services transforming young lives</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Residential Care -->
                <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-xl transition-all hover:scale-105">
                    <div class="w-16 h-16 bg-gradient-to-br from-blue-500 to-blue-400 rounded-full flex items-center justify-center mb-4">
                        <i class="fa-solid fa-home text-white text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-slate-800 mb-3">Residential Care</h3>
                    <p class="text-slate-600 leading-relaxed">
                        Safe housing and nurturing environment for children rescued from the streets, providing stability and care.
                    </p>
                </div>
                
                <!-- Education Programs -->
                <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-xl transition-all hover:scale-105">
                    <div class="w-16 h-16 bg-gradient-to-br from-success to-green-400 rounded-full flex items-center justify-center mb-4">
                        <i class="fa-solid fa-graduation-cap text-white text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-slate-800 mb-3">Education Programs (ALS)</h3>
                    <p class="text-slate-600 leading-relaxed">
                        DepEd-accredited Alternative Learning System providing quality education to out-of-school youth.
                    </p>
                </div>
                
                <!-- Independent Living Program -->
                <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-xl transition-all hover:scale-105">
                    <div class="w-16 h-16 bg-gradient-to-br from-accent to-orange-400 rounded-full flex items-center justify-center mb-4">
                        <i class="fa-solid fa-person-walking text-white text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-slate-800 mb-3">Independent Living (ILP)</h3>
                    <p class="text-slate-600 leading-relaxed">
                        Transitional support for youth aging out of care, preparing them for self-sustaining lives.
                    </p>
                </div>
                
                <!-- Open Day Center -->
                <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-xl transition-all hover:scale-105">
                    <div class="w-16 h-16 bg-gradient-to-br from-purple-500 to-purple-400 rounded-full flex items-center justify-center mb-4">
                        <i class="fa-solid fa-door-open text-white text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-slate-800 mb-3">Open Day Center (ODC)</h3>
                    <p class="text-slate-600 leading-relaxed">
                        Community-based services and street outreach programs connecting with vulnerable children.
                    </p>
                </div>
                
                <!-- Health & Wellness -->
                <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-xl transition-all hover:scale-105">
                    <div class="w-16 h-16 bg-gradient-to-br from-red-500 to-pink-400 rounded-full flex items-center justify-center mb-4">
                        <i class="fa-solid fa-heart-pulse text-white text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-slate-800 mb-3">Health & Wellness</h3>
                    <p class="text-slate-600 leading-relaxed">
                        Medical care, counseling, HIV/AIDS awareness, and comprehensive health services.
                    </p>
                </div>
                
                <!-- Skills Training -->
                <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-xl transition-all hover:scale-105">
                    <div class="w-16 h-16 bg-gradient-to-br from-yellow-500 to-yellow-400 rounded-full flex items-center justify-center mb-4">
                        <i class="fa-solid fa-tools text-white text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-slate-800 mb-3">Skills Training</h3>
                    <p class="text-slate-600 leading-relaxed">
                        Vocational training in agriculture, arts, and essential life skills for future independence.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Achievements Section -->
<section class="py-16 bg-white">
    <div class="container mx-auto px-4">
        <div class="max-w-6xl mx-auto">
            <div class="text-center mb-12">
                <h2 class="text-4xl font-bold text-slate-800 mb-4">
                    <i class="fa-solid fa-trophy text-accent"></i> Our Achievements
                </h2>
                <p class="text-slate-600 text-lg">Milestones that mark our journey of impact</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Facilities -->
                <div class="bg-gradient-to-br from-blue-50 to-white rounded-2xl shadow-lg p-8 border-t-4 border-primary">
                    <div class="flex items-center gap-4 mb-6">
                        <div class="w-14 h-14 bg-primary rounded-full flex items-center justify-center">
                            <i class="fa-solid fa-building text-white text-xl"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-800">Multiple Facilities</h3>
                    </div>
                    <ul class="space-y-3">
                        <li class="flex items-start gap-3">
                            <i class="fa-solid fa-check-circle text-success mt-1"></i>
                            <span class="text-slate-700">Residential homes in Bacolod City</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <i class="fa-solid fa-check-circle text-success mt-1"></i>
                            <span class="text-slate-700">Educational center with modern facilities</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <i class="fa-solid fa-check-circle text-success mt-1"></i>
                            <span class="text-slate-700">FAITH Farm - sustainable agricultural project</span>
                        </li>
                    </ul>
                </div>
                
                <!-- Recognition -->
                <div class="bg-gradient-to-br from-green-50 to-white rounded-2xl shadow-lg p-8 border-t-4 border-success">
                    <div class="flex items-center gap-4 mb-6">
                        <div class="w-14 h-14 bg-success rounded-full flex items-center justify-center">
                            <i class="fa-solid fa-award text-white text-xl"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-800">DepEd Recognition</h3>
                    </div>
                    <p class="text-slate-700 leading-relaxed mb-4">
                        Officially recognized as an <strong>Alternative Learning System (ALS) site</strong> by the 
                        Department of Education, ensuring quality education for out-of-school youth.
                    </p>
                    <div class="bg-white rounded-lg p-4 border-l-4 border-success">
                        <p class="text-sm text-slate-600 italic">
                            "Providing accessible, quality education to those who need it most."
                        </p>
                    </div>
                </div>
                
                <!-- ILP Success -->
                <div class="bg-gradient-to-br from-orange-50 to-white rounded-2xl shadow-lg p-8 border-t-4 border-accent">
                    <div class="flex items-center gap-4 mb-6">
                        <div class="w-14 h-14 bg-accent rounded-full flex items-center justify-center">
                            <i class="fa-solid fa-users text-white text-xl"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-800">200+ Youth Empowered</h3>
                    </div>
                    <p class="text-slate-700 leading-relaxed mb-4">
                        Through the <strong>Independent Living Program</strong>, more than 200 youth have successfully 
                        transitioned into independent, self-sustaining lives through comprehensive support and skill development.
                    </p>
                    <div class="flex items-center gap-2 text-accent font-semibold">
                        <i class="fa-solid fa-arrow-trend-up"></i>
                        <span>Building futures, one youth at a time</span>
                    </div>
                </div>
                
                <!-- FAITH Farm -->
                <div class="bg-gradient-to-br from-purple-50 to-white rounded-2xl shadow-lg p-8 border-t-4 border-purple-500">
                    <div class="flex items-center gap-4 mb-6">
                        <div class="w-14 h-14 bg-purple-500 rounded-full flex items-center justify-center">
                            <i class="fa-solid fa-seedling text-white text-xl"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-800">FAITH Farm & Learning Hub</h3>
                    </div>
                    <p class="text-slate-700 leading-relaxed mb-4">
                        Established sustainable agricultural and educational facilities offering hands-on learning and 
                        vocational training while promoting environmental stewardship.
                    </p>
                    <div class="bg-white rounded-lg p-4 border-l-4 border-purple-500">
                        <p class="text-sm text-slate-600 italic">
                            "Teaching sustainable living through agriculture and environmental care."
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Community Impact Section -->
<section class="py-16 bg-gradient-to-br from-slate-50 to-blue-50">
    <div class="container mx-auto px-4">
        <div class="max-w-5xl mx-auto">
            <div class="bg-gradient-to-r from-success to-green-600 rounded-2xl shadow-2xl p-10 text-white">
                <div class="text-center mb-8">
                    <h2 class="text-4xl font-bold mb-4">
                        <i class="fa-solid fa-hands-holding-circle"></i> Community Impact
                    </h2>
                    <div class="w-24 h-1 bg-white mx-auto rounded-full opacity-50"></div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="bg-white bg-opacity-10 backdrop-blur-sm rounded-xl p-6">
                        <div class="flex items-center gap-4 mb-4">
                            <div class="w-12 h-12 bg-white bg-opacity-20 rounded-full flex items-center justify-center">
                                <i class="fa-solid fa-hand-holding-heart text-2xl"></i>
                            </div>
                            <h3 class="text-xl font-bold">Health & Social Support</h3>
                        </div>
                        <p class="leading-relaxed text-green-50">
                            Comprehensive health services, counseling, and social support addressing physical and emotional 
                            well-being of children and youth.
                        </p>
                    </div>
                    
                    <div class="bg-white bg-opacity-10 backdrop-blur-sm rounded-xl p-6">
                        <div class="flex items-center gap-4 mb-4">
                            <div class="w-12 h-12 bg-white bg-opacity-20 rounded-full flex items-center justify-center">
                                <i class="fa-solid fa-people-group text-2xl"></i>
                            </div>
                            <h3 class="text-xl font-bold">Street Outreach</h3>
                        </div>
                        <p class="leading-relaxed text-green-50">
                            Regular outreach programs and street reach-out initiatives ensure collection and distribution 
                            of essential goods and resources to vulnerable communities.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Mission & Vision Section -->
<section class="py-16 bg-white">
    <div class="container mx-auto px-4">
        <div class="max-w-5xl mx-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Mission -->
                <div class="bg-gradient-to-br from-primary to-blue-600 rounded-2xl shadow-xl p-8 text-white">
                    <div class="text-center mb-6">
                        <div class="w-16 h-16 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fa-solid fa-bullseye text-3xl"></i>
                        </div>
                        <h3 class="text-3xl font-bold">Our Mission</h3>
                    </div>
                    <p class="text-lg leading-relaxed text-blue-50 text-center">
                        To create a conducive environment that fosters opportunities for growth and development through 
                        education and training for the youth at risk to reach their full potential and improved quality of life.
                    </p>
                </div>
                
                <!-- Vision -->
                <div class="bg-gradient-to-br from-success to-green-600 rounded-2xl shadow-xl p-8 text-white">
                    <div class="text-center mb-6">
                        <div class="w-16 h-16 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fa-solid fa-eye text-3xl"></i>
                        </div>
                        <h3 class="text-3xl font-bold">Our Vision</h3>
                    </div>
                    <p class="text-lg leading-relaxed text-green-50 text-center">
                        We envision a safe community going an extra mile to reach out, to journey, and to empower the youth 
                        to become valued members of the society.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Organizational Chart Section -->
<section class="py-16 bg-gradient-to-br from-slate-50 to-blue-50">
    <div class="container mx-auto px-4">
        <div class="max-w-6xl mx-auto">
            <div class="text-center mb-12">
                <h2 class="text-4xl font-bold text-slate-800 mb-4">
                    <i class="fa-solid fa-sitemap text-primary"></i> Organizational Chart 2025
                </h2>
                <p class="text-slate-600 text-lg">Our leadership structure and team hierarchy</p>
                <div class="w-24 h-1 bg-gradient-to-r from-primary to-success mx-auto rounded-full mt-4"></div>
            </div>
            
            <!-- Chart Container -->
            <div class="bg-white rounded-2xl shadow-xl p-8 overflow-hidden">
                <div class="flex justify-center items-center">
                    <img src="<?php echo SITE_URL; ?>/assets/img/ORGANIZATIONALCHART.png" 
                         alt="Virlanie FAITH Organizational Chart 2025" 
                         class="w-full h-auto max-w-5xl rounded-lg shadow-md hover:shadow-xl transition-shadow duration-300"
                         loading="lazy">
                </div>
            </div>
            
            <!-- Optional: Key Personnel Highlight -->
            <div class="mt-8 bg-gradient-to-r from-primary to-blue-600 rounded-xl p-6 text-white text-center">
                <p class="text-lg">
                    <i class="fa-solid fa-info-circle mr-2"></i>
                    Led by our dedicated team of professionals committed to transforming young lives
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Development Team Section -->
<section class="py-16 bg-white">
    <div class="container mx-auto px-4">
        <div class="max-w-6xl mx-auto">
            <div class="text-center mb-12">
                <h2 class="text-4xl font-bold text-slate-800 mb-4">
                    <i class="fa-solid fa-code text-primary"></i> Development Team
                </h2>
                <p class="text-slate-600 text-lg">Meet the talented individuals who built VirSprout</p>
                <div class="w-24 h-1 bg-gradient-to-r from-primary to-success mx-auto rounded-full mt-4"></div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Project Manager -->
                <div class="bg-white rounded-xl p-6 shadow-md hover:shadow-xl transition-all hover:-translate-y-2">
                    <div class="text-center">
                        <div class="w-20 h-20 bg-gradient-to-br from-primary to-blue-400 rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg">
                            <i class="fa-solid fa-user-tie text-white text-2xl"></i>
                        </div>
                        <h3 class="font-bold text-lg text-slate-800 mb-1">Alteyah Marree D. Hausan</h3>
                        <p class="text-primary font-semibold text-sm mb-2">Project Manager</p>
                        <p class="text-xs text-slate-600">Strategic planning and project coordination</p>
                    </div>
                </div>

                <!-- System Analyst -->
                <div class="bg-white rounded-xl p-6 shadow-md hover:shadow-xl transition-all hover:-translate-y-2">
                    <div class="text-center">
                        <div class="w-20 h-20 bg-gradient-to-br from-success to-green-400 rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg">
                            <i class="fa-solid fa-chart-line text-white text-2xl"></i>
                        </div>
                        <h3 class="font-bold text-lg text-slate-800 mb-1">John Lloyd O. Romano</h3>
                        <p class="text-success font-semibold text-sm mb-2">System Analyst</p>
                        <p class="text-xs text-slate-600">Requirements analysis and system design</p>
                    </div>
                </div>

                <!-- Lead Programmer -->
                <div class="bg-white rounded-xl p-6 shadow-md hover:shadow-xl transition-all hover:-translate-y-2">
                    <div class="text-center">
                        <div class="w-20 h-20 bg-gradient-to-br from-accent to-orange-400 rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg">
                            <i class="fa-solid fa-laptop-code text-white text-2xl"></i>
                        </div>
                        <h3 class="font-bold text-lg text-slate-800 mb-1">Jan Rey U. Gorre</h3>
                        <p class="text-accent font-semibold text-sm mb-2">Lead Programmer</p>
                        <p class="text-xs text-slate-600">Core development and architecture</p>
                    </div>
                </div>

                <!-- Assistant Programmer -->
                <div class="bg-white rounded-xl p-6 shadow-md hover:shadow-xl transition-all hover:-translate-y-2">
                    <div class="text-center">
                        <div class="w-20 h-20 bg-gradient-to-br from-purple-500 to-purple-400 rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg">
                            <i class="fa-solid fa-code text-white text-2xl"></i>
                        </div>
                        <h3 class="font-bold text-lg text-slate-800 mb-1">Meljah Feve R. Soliva</h3>
                        <p class="text-purple-600 font-semibold text-sm mb-2">Assistant Programmer</p>
                        <p class="text-xs text-slate-600">Development support and implementation</p>
                    </div>
                </div>
            </div>
            
            <!-- Team Quote -->
            <div class="bg-gradient-to-r from-slate-100 to-blue-50 rounded-xl p-8 text-center border border-slate-200">
                <i class="fa-solid fa-quote-left text-3xl text-primary opacity-50 mb-4"></i>
                <p class="text-xl font-semibold text-slate-800 mb-2">
                    "Built with passion by Team 4MULA"
                </p>
                <p class="text-slate-600">
                    Dedicated to creating technology solutions that make a positive impact
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="py-16 bg-gradient-to-r from-primary to-blue-600 text-white">
    <div class="container mx-auto px-4 text-center">
        <h2 class="text-4xl font-bold mb-4">Join Us in Making a Difference</h2>
        <p class="text-xl text-blue-100 mb-8 max-w-2xl mx-auto">
            Your support can transform lives. Whether through donations or volunteering, every contribution counts.
        </p>
        <div class="flex flex-wrap justify-center gap-4">
            <a href="<?php echo SITE_URL; ?>/user/donate.php" 
               class="bg-white text-primary px-8 py-4 rounded-lg font-bold hover:bg-blue-50 transition-all shadow-lg hover:shadow-xl hover:scale-105">
                <i class="fa-solid fa-hand-holding-dollar"></i> Donate Now
            </a>
            <a href="<?php echo SITE_URL; ?>/user/volunteer.php" 
               class="bg-success text-white px-8 py-4 rounded-lg font-bold hover:bg-green-700 transition-all shadow-lg hover:shadow-xl hover:scale-105">
                <i class="fa-solid fa-handshake"></i> Volunteer With Us
            </a>
        </div>
    </div>
</section>

<?php include '../templates/footer.php'; ?>
