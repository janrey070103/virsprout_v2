<?php
// Landing Page
require_once '../includes/config.php';
require_once '../includes/db.php';

include '../templates/header.php';
include '../templates/nav_public.php';
?>

<!-- Hero Section -->
<section class="bg-gradient-to-r from-primary to-blue-600 text-white py-20">
    <div class="container mx-auto text-center px-4">
        <div class="flex items-center justify-center gap-4 mb-4">
            <img src="<?php echo SITE_URL; ?>/assets/img/logo.png?v=<?php echo time(); ?>" alt="<?php echo SITE_NAME; ?> Logo" class="h-24 w-24 object-contain">
            <h1 class="text-5xl font-bold">Grow Hope with <?php echo SITE_NAME; ?></h1>
        </div>
        <p class="text-xl mb-6 text-blue-100">Join us in making an impact through donations and volunteer work.</p>
        <div class="flex gap-4 justify-center">
            <a href="<?php echo SITE_URL; ?>/user/auth/signup.php" class="bg-accent text-white px-8 py-3 rounded-lg hover:bg-orange-600 transition font-semibold shadow-lg">
                <i class="fa-solid fa-user-plus"></i> Sign Up
            </a>
            <a href="<?php echo SITE_URL; ?>/user/auth/login.php" class="bg-white text-primary px-8 py-3 rounded-lg hover:bg-gray-100 transition font-semibold shadow-lg">
                <i class="fa-solid fa-sign-in-alt"></i> Log In
            </a>
        </div>
    </div>
</section>

<!-- Main Content -->
<section class="bg-background py-10">
    <div class="container mx-auto px-4">
        
        <!-- Event Calendar -->
        <div class="mb-12">
            <h2 class="text-3xl font-bold text-center text-primary mb-6">
                <i class="fa-solid fa-calendar-days"></i> Event Calendar
            </h2>
            <div id="calendar" class="max-w-4xl mx-auto bg-white p-4 shadow-lg rounded-lg"></div>
        </div>

        <!-- Upcoming Events -->
        <div id="events" class="mb-12">
            <h2 class="text-3xl font-bold text-center text-primary mb-6">
                <i class="fa-solid fa-calendar-check"></i> Upcoming Events
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php
                try {
                    // Check if start_date column exists, fallback to event_date or created_at
                    $stmt = $pdo->query("SELECT * FROM events WHERE archived = 0 ORDER BY created_at DESC LIMIT 3");
                    $events = $stmt->fetchAll();
                    
                    if (count($events) > 0) {
                        foreach($events as $row) { ?>
                            <div class="bg-white shadow-lg rounded-lg overflow-hidden hover:shadow-xl transition transform hover:-translate-y-1">
                                <?php if(!empty($row['image_path'])): ?>
                                    <img src="<?php echo SITE_URL; ?>/uploads/events/<?php echo htmlspecialchars($row['image_path']); ?>" 
                                         class="h-48 w-full object-cover" 
                                         alt="<?php echo htmlspecialchars($row['title']); ?>">
                                <?php elseif(!empty($row['image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($row['image_url']); ?>" 
                                         class="h-48 w-full object-cover" 
                                         alt="<?php echo htmlspecialchars($row['title']); ?>">
                                <?php else: ?>
                                    <div class="h-48 w-full bg-gradient-to-br from-primary to-blue-300 flex items-center justify-center">
                                        <i class="fa-solid fa-calendar-days text-white text-6xl"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="p-4">
                                    <h3 class="text-xl font-semibold text-primary mb-2">
                                        <?php echo htmlspecialchars($row['title']); ?>
                                    </h3>
                                    <p class="text-slate-600 text-sm mb-3">
                                        <?php echo htmlspecialchars(substr($row['description'] ?? 'No description', 0, 100)); ?>...
                                    </p>
                                    <div class="flex items-center gap-4 text-sm text-slate-500">
                                        <span>
                                            <i class="fa-solid fa-calendar-days text-primary"></i> 
                                            <?php 
                                            // Try different date fields
                                            $display_date = $row['start_date'] ?? $row['event_date'] ?? $row['created_at'] ?? date('Y-m-d');
                                            echo date('M d, Y', strtotime($display_date)); 
                                            ?>
                                        </span>
                                        <?php if(!empty($row['location'])): ?>
                                            <span>
                                                <i class="fa-solid fa-location-dot text-accent"></i> 
                                                <?php echo htmlspecialchars($row['location']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <a href="<?php echo SITE_URL; ?>/user/volunteer.php" 
                                       class="mt-4 block text-center bg-success text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                                        <i class="fa-solid fa-hand-holding-heart"></i> Volunteer
                                    </a>
                                </div>
                            </div>
                        <?php }
                    } else { ?>
                        <div class="col-span-3 text-center py-12">
                            <i class="fa-solid fa-calendar-xmark text-slate-300 text-6xl mb-4"></i>
                            <p class="text-slate-500 text-lg">No upcoming events at the moment. Check back soon!</p>
                        </div>
                    <?php }
                } catch (PDOException $e) {
                    error_log("Landing page events error: " . $e->getMessage());
                    ?>
                    <div class="col-span-3 text-center py-12">
                        <i class="fa-solid fa-exclamation-triangle text-yellow-400 text-6xl mb-4"></i>
                        <p class="text-slate-500 text-lg">Events will be available soon!</p>
                    </div>
                <?php } ?>
            </div>
        </div>

        <!-- Charity Updates -->
        <div id="updates" class="mb-12">
            <h2 class="text-3xl font-bold text-center text-success mb-6">
                <i class="fa-solid fa-newspaper"></i> Latest Charity Updates
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-5xl mx-auto">
                <?php
                try {
                    $updates = $pdo->query("SELECT * FROM charity_updates WHERE archived = 0 ORDER BY created_at DESC LIMIT 4");
                    $updatesList = $updates->fetchAll();
                    
                    if (count($updatesList) > 0) {
                        foreach($updatesList as $up) { ?>
                            <div class="bg-white shadow-lg rounded-lg p-6 flex gap-4 items-start hover:shadow-xl transition">
                                <div class="flex-shrink-0">
                                    <div class="w-12 h-12 bg-accent bg-opacity-10 rounded-full flex items-center justify-center">
                                        <i class="fa-solid fa-newspaper text-accent text-xl"></i>
                                    </div>
                                </div>
                                <div class="flex-1">
                                    <h3 class="font-semibold text-slate-800 text-lg mb-2">
                                        <?php echo htmlspecialchars($up['title']); ?>
                                    </h3>
                                    <p class="text-slate-600 text-sm mb-3">
                                        <?php echo htmlspecialchars(substr($up['content'], 0, 150)); ?>...
                                    </p>
                                    <p class="text-xs text-slate-400">
                                        <i class="fa-solid fa-clock"></i> 
                                        <?php echo date('F j, Y', strtotime($up['created_at'])); ?>
                                    </p>
                                </div>
                            </div>
                        <?php }
                    } else { ?>
                        <div class="col-span-2 text-center py-12">
                            <i class="fa-solid fa-inbox text-slate-300 text-6xl mb-4"></i>
                            <p class="text-slate-500 text-lg">No updates available at the moment.</p>
                        </div>
                    <?php }
                } catch (PDOException $e) {
                    error_log("Landing page updates error: " . $e->getMessage());
                    ?>
                    <div class="col-span-2 text-center py-12">
                        <i class="fa-solid fa-exclamation-triangle text-yellow-400 text-6xl mb-4"></i>
                        <p class="text-slate-500 text-lg">Updates will be available soon!</p>
                    </div>
                <?php } ?>
            </div>
        </div>

        <!-- Call to Action -->
        <div class="bg-gradient-to-r from-success to-green-600 text-white rounded-2xl p-12 text-center shadow-xl">
            <h2 class="text-4xl font-bold mb-4">Ready to Make a Difference?</h2>
            <p class="text-xl mb-6 text-green-100">Join our community of donors and volunteers today!</p>
            <div class="flex gap-4 justify-center flex-wrap">
                <a href="<?php echo SITE_URL; ?>/user/auth/signup.php" 
                   class="bg-white text-success px-8 py-3 rounded-lg hover:bg-gray-100 transition font-semibold shadow-lg">
                    <i class="fa-solid fa-user-plus"></i> Create Account
                </a>
                <a href="<?php echo SITE_URL; ?>/user/donate.php" 
                   class="bg-accent text-white px-8 py-3 rounded-lg hover:bg-orange-600 transition font-semibold shadow-lg">
                    <i class="fa-solid fa-hand-holding-dollar"></i> Donate Now
                </a>
                <a href="<?php echo SITE_URL; ?>/landing/about.php" 
                   class="bg-transparent border-2 border-white text-white px-8 py-3 rounded-lg hover:bg-white hover:text-success transition font-semibold">
                    <i class="fa-solid fa-info-circle"></i> Learn More
                </a>
            </div>
        </div>

    </div>
</section>

<!-- FullCalendar CSS -->
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet">

<!-- Custom Calendar Styling -->
<style>
/* Calendar Container */
#calendar {
    font-family: 'Inter', sans-serif;
}

/* Remove uppercase transformation from event titles */
.fc-event-title {
    text-transform: none !important;
    font-weight: 600;
    font-size: 0.8125rem;
    line-height: 1.2;
}

/* Event styling */
.fc-event {
    border: none !important;
    padding: 3px 6px;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.2s ease;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.fc-event:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

/* Calendar header buttons */
.fc-button {
    background-color: #3B82F6 !important;
    border-color: #3B82F6 !important;
    text-transform: capitalize !important;
    font-weight: 600 !important;
    padding: 0.5rem 1rem !important;
    border-radius: 0.5rem !important;
    transition: all 0.2s ease !important;
    box-shadow: 0 1px 3px rgba(59, 130, 246, 0.2) !important;
}

.fc-button:hover {
    background-color: #2563EB !important;
    border-color: #2563EB !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4) !important;
}

.fc-button:active {
    background-color: #1D4ED8 !important;
    border-color: #1D4ED8 !important;
    transform: translateY(0);
}

.fc-button-primary:disabled {
    background-color: #9CA3AF !important;
    border-color: #9CA3AF !important;
    opacity: 0.6;
}

/* Today button */
.fc-today-button {
    background-color: #10B981 !important;
    border-color: #10B981 !important;
}

.fc-today-button:hover {
    background-color: #059669 !important;
    border-color: #059669 !important;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4) !important;
}

/* Calendar title */
.fc-toolbar-title {
    font-size: 1.75rem !important;
    font-weight: 700 !important;
    color: #1E293B;
}

/* Today's date highlight */
.fc-day-today {
    background-color: #EFF6FF !important;
}

/* Day headers */
.fc-col-header-cell {
    background-color: #F8FAFC;
    font-weight: 600;
    color: #475569;
    padding: 0.75rem 0;
}

/* Day numbers */
.fc-daygrid-day-number {
    color: #64748B;
    font-weight: 500;
    padding: 0.5rem;
}

/* More link styling */
.fc-more-link {
    color: #3B82F6 !important;
    font-weight: 500;
}

.fc-more-link:hover {
    color: #2563EB !important;
    text-decoration: underline;
}

/* List view styling */
.fc-list-event:hover td {
    background-color: #F1F5F9 !important;
}

.fc-list-event-title {
    text-transform: none !important;
}

/* Modal animations */
#eventModal .bg-white {
    transform: scale(0.95);
    opacity: 0;
    transition: all 0.3s ease-out;
}

#eventModal:not(.hidden) .bg-white {
    transform: scale(1);
    opacity: 1;
}

/* Dynamic Image Gallery Layouts */
.image-gallery {
    display: grid;
    gap: 0.5rem;
    border-radius: 1rem;
    overflow: hidden;
}

/* Single Image: Full Width */
.image-gallery.single {
    grid-template-columns: 1fr;
}

/* Two Images: Side by Side */
.image-gallery.double {
    grid-template-columns: 1fr 1fr;
}

/* Three Images: Hero + 2 Stack */
.image-gallery.triple {
    grid-template-columns: 1fr 1fr;
    grid-template-rows: 1fr 1fr;
}

.image-gallery.triple .gallery-image:first-child {
    grid-row: span 2;
}

/* Four Images: 2×2 Grid */
.image-gallery.quad {
    grid-template-columns: repeat(2, 1fr);
    grid-template-rows: repeat(2, 1fr);
}

/* Five+ Images: Pinterest-style */
.image-gallery.multiple {
    grid-template-columns: repeat(3, 1fr);
}

.image-gallery.multiple .gallery-image:first-child {
    grid-column: span 2;
    grid-row: span 2;
}

/* Gallery Image Styling */
.gallery-image {
    position: relative;
    overflow: hidden;
    background: #F1F5F9;
    aspect-ratio: 4/3;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.gallery-image:hover {
    transform: scale(1.02);
    z-index: 1;
}

.gallery-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: opacity 0.3s ease;
}

.gallery-image img.loading {
    opacity: 0.5;
}

/* Responsive Gallery */
@media (max-width: 768px) {
    .image-gallery.double,
    .image-gallery.triple,
    .image-gallery.quad,
    .image-gallery.multiple {
        grid-template-columns: 1fr;
        grid-template-rows: auto;
    }
    
    .image-gallery .gallery-image:first-child {
        grid-column: 1;
        grid-row: 1;
    }
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .fc-toolbar {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .fc-toolbar-title {
        font-size: 1.25rem !important;
    }
    
    .fc-button {
        font-size: 0.875rem !important;
        padding: 0.375rem 0.75rem !important;
    }
}
</style>

<!-- Event Details Modal -->
<div id="eventModal" class="hidden fixed inset-0 bg-black bg-opacity-60 flex items-center justify-center z-50 p-4 backdrop-blur-sm">
    <div class="bg-white rounded-3xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden">
        <!-- Modal Header with Image Background -->
        <div class="relative">
            <div id="modalHeaderImage" class="h-48 bg-gradient-to-br from-blue-500 via-blue-600 to-blue-700 relative overflow-hidden">
                <img id="modalHeaderImageSrc" class="w-full h-full object-cover opacity-0" alt="Event">
                <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
            </div>
            <button onclick="closeEventModal()" 
                    class="absolute top-4 right-4 bg-white/10 backdrop-blur-md hover:bg-white/20 text-white rounded-full w-10 h-10 flex items-center justify-center transition-all hover:scale-110 shadow-lg">
                <i class="fa-solid fa-times text-lg"></i>
            </button>
            <div class="absolute bottom-0 left-0 right-0 p-6">
                <div id="modalStatusBadgeHeader" class="mb-2"></div>
                <h3 id="modalTitle" class="text-3xl font-bold text-white drop-shadow-lg">Event Details</h3>
            </div>
        </div>
        
        <!-- Modal Body with Clean Layout -->
        <div class="p-8 overflow-y-auto" style="max-height: calc(90vh - 12rem);">
            <!-- Image Gallery - Dynamic Grid Layout -->
            <div id="modalImageGallery" class="hidden mb-6"></div>
            
            <!-- Event Details Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <!-- Date & Time -->
                <div class="flex items-start gap-4">
                    <div class="flex-shrink-0 w-12 h-12 bg-blue-50 rounded-xl flex items-center justify-center">
                        <i class="fa-solid fa-calendar-days text-blue-600 text-xl"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Date & Time</p>
                        <p id="modalDateTime" class="text-slate-900 font-semibold text-sm leading-tight">Loading...</p>
                    </div>
                </div>
                
                <!-- Location -->
                <div id="modalLocationContainer" class="flex items-start gap-4">
                    <div class="flex-shrink-0 w-12 h-12 bg-orange-50 rounded-xl flex items-center justify-center">
                        <i class="fa-solid fa-location-dot text-orange-600 text-xl"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Location</p>
                        <p id="modalLocation" class="text-slate-900 font-semibold text-sm leading-tight">Loading...</p>
                    </div>
                </div>
                
                <!-- Capacity -->
                <div id="modalCapacityContainer" class="flex items-start gap-4">
                    <div class="flex-shrink-0 w-12 h-12 bg-green-50 rounded-xl flex items-center justify-center">
                        <i class="fa-solid fa-users text-green-600 text-xl"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Capacity</p>
                        <p id="modalCapacity" class="text-slate-900 font-semibold text-sm">Loading...</p>
                    </div>
                </div>
                
                <!-- Status -->
                <div class="flex items-start gap-4">
                    <div class="flex-shrink-0 w-12 h-12 bg-purple-50 rounded-xl flex items-center justify-center">
                        <i class="fa-solid fa-info-circle text-purple-600 text-xl"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Status</p>
                        <div id="modalStatusBadgeBody"></div>
                    </div>
                </div>
            </div>
            
            <!-- Description Section -->
            <div class="border-t border-slate-200 pt-6">
                <h4 class="text-sm font-bold text-slate-900 uppercase tracking-wide mb-3 flex items-center gap-2">
                    <i class="fa-solid fa-align-left text-slate-400"></i>
                    About This Event
                </h4>
                <p id="modalDescription" class="text-slate-700 leading-relaxed">Loading...</p>
            </div>
            
            <!-- Action Buttons -->
            <div class="mt-8 flex gap-3">
                <a id="modalVolunteerBtn" 
                   href="<?php echo SITE_URL; ?>/user/volunteer.php" 
                   class="flex-1 bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white px-6 py-4 rounded-xl font-bold text-center transition-all shadow-lg hover:shadow-xl hover:scale-105 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-hand-holding-heart"></i>
                    <span>Join as Volunteer</span>
                </a>
                <button onclick="closeEventModal()" 
                        class="px-6 py-4 border-2 border-slate-300 text-slate-700 rounded-xl font-semibold hover:bg-slate-50 transition-all">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes scale-in {
    from {
        transform: scale(0.9);
        opacity: 0;
    }
    to {
        transform: scale(1);
        opacity: 1;
    }
}

.animate-scale-in {
    animation: scale-in 0.3s ease-out;
}
</style>

<!-- FullCalendar JS -->
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
<script>
let currentEventData = null;

// Format date range for display
function formatEventDate(start, end) {
    const startDate = new Date(start);
    const endDate = end ? new Date(end) : null;
    
    const options = { month: 'long', day: 'numeric', year: 'numeric' };
    const timeOptions = { hour: 'numeric', minute: '2-digit', hour12: true };
    
    let dateStr = startDate.toLocaleDateString('en-US', options);
    
    // Add time if available
    if (start.includes('T') || start.includes(' ')) {
        dateStr += ' at ' + startDate.toLocaleTimeString('en-US', timeOptions);
    }
    
    // Add end date if different
    if (endDate && endDate.toDateString() !== startDate.toDateString()) {
        dateStr += ' - ' + endDate.toLocaleDateString('en-US', options);
    }
    
    return dateStr;
}

// Get status badge HTML
function getStatusBadge(status) {
    const badges = {
        'upcoming': '<span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg text-xs font-bold uppercase tracking-wide"><i class="fa-solid fa-clock"></i> Upcoming</span>',
        'ongoing': '<span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-green-100 text-green-700 rounded-lg text-xs font-bold uppercase tracking-wide"><i class="fa-solid fa-circle-dot fa-fade"></i> Ongoing</span>',
        'finished': '<span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 text-slate-700 rounded-lg text-xs font-bold uppercase tracking-wide"><i class="fa-solid fa-check-circle"></i> Finished</span>'
    };
    return badges[status] || '';
}

// Open event modal
function openEventModal(eventData) {
    currentEventData = eventData;
    
    // Set title
    document.getElementById('modalTitle').textContent = eventData.title;
    
    // Build dynamic image gallery
    const galleryContainer = document.getElementById('modalImageGallery');
    const images = eventData.images || [];
    
    if (images.length > 0) {
        // Determine gallery layout class based on image count
        let layoutClass = 'single';
        if (images.length === 2) layoutClass = 'double';
        else if (images.length === 3) layoutClass = 'triple';
        else if (images.length === 4) layoutClass = 'quad';
        else if (images.length >= 5) layoutClass = 'multiple';
        
        // Build gallery HTML
        let galleryHTML = `<div class="image-gallery ${layoutClass}">`;
        
        images.forEach((img, index) => {
            const imgSrc = img.type === 'url' 
                ? img.value 
                : '<?php echo SITE_URL; ?>/uploads/events/' + img.value;
            
            galleryHTML += `
                <div class="gallery-image">
                    <img src="${imgSrc}" 
                         alt="Event Image ${index + 1}" 
                         class="loading"
                         onload="this.classList.remove('loading')">
                </div>
            `;
        });
        
        galleryHTML += '</div>';
        galleryContainer.innerHTML = galleryHTML;
        galleryContainer.classList.remove('hidden');
        
        // Set header image (use first image)
        const headerImageSrc = document.getElementById('modalHeaderImageSrc');
        const firstImgSrc = images[0].type === 'url' 
            ? images[0].value 
            : '<?php echo SITE_URL; ?>/uploads/events/' + images[0].value;
        headerImageSrc.src = firstImgSrc;
        headerImageSrc.classList.remove('opacity-0');
        headerImageSrc.classList.add('opacity-100');
    } else {
        galleryContainer.classList.add('hidden');
        const headerImageSrc = document.getElementById('modalHeaderImageSrc');
        headerImageSrc.classList.remove('opacity-100');
        headerImageSrc.classList.add('opacity-0');
    }
    
    // Set status badges
    const status = eventData.status || 'upcoming';
    const statusBadgeHTML = getStatusBadge(status);
    document.getElementById('modalStatusBadgeHeader').innerHTML = statusBadgeHTML;
    document.getElementById('modalStatusBadgeBody').innerHTML = statusBadgeHTML;
    
    // Set date & time
    document.getElementById('modalDateTime').textContent = formatEventDate(
        eventData.start, 
        eventData.end
    );
    
    // Set location
    const locationContainer = document.getElementById('modalLocationContainer');
    const location = eventData.location || '';
    if (location && location.trim() !== '') {
        document.getElementById('modalLocation').textContent = location;
        locationContainer.classList.remove('hidden');
    } else {
        locationContainer.classList.add('hidden');
    }
    
    // Set capacity
    const capacityContainer = document.getElementById('modalCapacityContainer');
    const capacity = eventData.capacity || 0;
    if (capacity > 0) {
        document.getElementById('modalCapacity').textContent = capacity + ' volunteers needed';
        capacityContainer.classList.remove('hidden');
    } else {
        capacityContainer.classList.add('hidden');
    }
    
    // Set description
    const description = eventData.description || 'No description available for this event.';
    document.getElementById('modalDescription').textContent = description;
    
    // Set volunteer button link
    const volunteerBtn = document.getElementById('modalVolunteerBtn');
    if (eventData.id) {
        volunteerBtn.href = '<?php echo SITE_URL; ?>/user/volunteer.php?event_id=' + eventData.id;
    }
    
    // Show modal with animation
    const modal = document.getElementById('eventModal');
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    
    // Trigger animation
    setTimeout(() => {
        modal.querySelector('.bg-white').classList.add('scale-100');
    }, 10);
}

// Close event modal
function closeEventModal() {
    document.getElementById('eventModal').classList.add('hidden');
    document.body.style.overflow = 'auto'; // Restore scrolling
    currentEventData = null;
}

// Close modal when clicking outside
document.getElementById('eventModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeEventModal();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && currentEventData) {
        closeEventModal();
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar');
    
    if (calendarEl) {
        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,listWeek'
            },
            events: '<?php echo SITE_URL; ?>/api/calendar_events.php',
            eventDisplay: 'block',
            displayEventTime: false,
            height: 'auto',
            eventClick: function(info) {
                info.jsEvent.preventDefault();
                // Pass the event data with images array
                openEventModal({
                    id: info.event.id,
                    title: info.event.title,
                    start: info.event.startStr,
                    end: info.event.endStr,
                    description: info.event.extendedProps.description,
                    location: info.event.extendedProps.location,
                    capacity: info.event.extendedProps.capacity,
                    status: info.event.extendedProps.status,
                    images: info.event.extendedProps.images || [],
                    image_count: info.event.extendedProps.image_count || 0
                });
            },
            eventDidMount: function(info) {
                // Add tooltip
                const tooltipText = info.event.title;
                const location = info.event.extendedProps.location;
                info.el.title = tooltipText + (location ? '\n📍 ' + location : '');
                
                // Add hover effect
                info.el.style.transition = 'all 0.2s ease';
                info.el.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.05)';
                    this.style.zIndex = '10';
                });
                info.el.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                    this.style.zIndex = '1';
                });
            },
            // Responsive behavior
            windowResize: function(view) {
                if (window.innerWidth < 768) {
                    calendar.changeView('listWeek');
                } else {
                    calendar.changeView('dayGridMonth');
                }
            }
        });
        
        calendar.render();
        
        // Set initial view based on screen size
        if (window.innerWidth < 768) {
            calendar.changeView('listWeek');
        }
    }
});
</script>

<?php include '../templates/footer.php'; ?>
