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
            <div id="calendar" class="max-w-5xl mx-auto bg-white p-6 shadow-2xl rounded-2xl border border-slate-100"></div>
        </div>

        <!-- Upcoming Events -->
        <div id="events" class="mb-12">
            <h2 class="text-3xl font-bold text-center text-primary mb-6">
                <i class="fa-solid fa-calendar-check"></i> Upcoming Events
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-7xl mx-auto">
                <?php
                try {
                    // Fetch only upcoming events (start_date >= today) ordered by start_date, limit to 3 most recent
                    $stmt = $pdo->query("SELECT * FROM events WHERE archived = 0 AND (start_date >= CURDATE() OR start_date IS NULL) ORDER BY start_date ASC, created_at DESC LIMIT 3");
                    $events = $stmt->fetchAll();
                    
                    if (count($events) > 0) {
                        foreach($events as $row) { 
                            // Determine which image to display (priority: image1, image2, image3, image4, image_path, image_url)
                            $coverImage = null;
                            $isUrl = false;
                            
                            if (!empty($row['image1'])) {
                                // Check if image1 is a URL or file path
                                if (filter_var($row['image1'], FILTER_VALIDATE_URL)) {
                                    $coverImage = $row['image1'];
                                    $isUrl = true;
                                } else {
                                    $coverImage = $row['image1'];
                                    $isUrl = false;
                                }
                            } elseif (!empty($row['image2'])) {
                                $coverImage = $row['image2'];
                                $isUrl = !filter_var($row['image2'], FILTER_VALIDATE_URL) ? false : true;
                            } elseif (!empty($row['image3'])) {
                                $coverImage = $row['image3'];
                                $isUrl = !filter_var($row['image3'], FILTER_VALIDATE_URL) ? false : true;
                            } elseif (!empty($row['image4'])) {
                                $coverImage = $row['image4'];
                                $isUrl = !filter_var($row['image4'], FILTER_VALIDATE_URL) ? false : true;
                            } elseif (!empty($row['image_path'])) {
                                $coverImage = $row['image_path'];
                                $isUrl = false;
                            } elseif (!empty($row['image_url'])) {
                                $coverImage = $row['image_url'];
                                $isUrl = true;
                            }
                            ?>
                            <div class="bg-white shadow-lg rounded-lg overflow-hidden hover:shadow-xl transition">
                                <?php if($coverImage): ?>
                                    <?php if($isUrl): ?>
                                        <img src="<?php echo htmlspecialchars($coverImage); ?>" 
                                             class="w-full h-48 object-cover" 
                                             alt="<?php echo htmlspecialchars($row['title']); ?>">
                                    <?php else: ?>
                                        <img src="<?php echo SITE_URL; ?>/uploads/events/<?php echo htmlspecialchars($coverImage); ?>" 
                                             class="w-full h-48 object-cover" 
                                             alt="<?php echo htmlspecialchars($row['title']); ?>">
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="w-full h-48 bg-gradient-to-br from-primary to-blue-300 flex items-center justify-center">
                                        <i class="fa-solid fa-calendar-days text-white text-6xl"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="p-6">
                                    <h3 class="font-semibold text-slate-800 text-lg mb-2">
                                        <?php echo htmlspecialchars($row['title']); ?>
                                    </h3>
                                    <p class="text-slate-600 text-sm mb-3">
                                        <?php echo htmlspecialchars(substr($row['description'] ?? 'No description', 0, 150)); ?>...
                                    </p>
                                    <div class="flex flex-col gap-2 mb-3">
                                        <p class="text-xs text-slate-500 flex items-center gap-2">
                                            <i class="fa-solid fa-calendar-days text-primary"></i> 
                                            <?php 
                                            // Try different date fields
                                            $display_date = $row['start_date'] ?? $row['event_date'] ?? $row['created_at'] ?? date('Y-m-d');
                                            echo date('F j, Y', strtotime($display_date)); 
                                            ?>
                                        </p>
                                        <?php if(!empty($row['location'])): ?>
                                            <p class="text-xs text-slate-500 flex items-center gap-2">
                                                <i class="fa-solid fa-location-dot text-accent"></i> 
                                                <?php echo htmlspecialchars($row['location']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <a href="<?php echo SITE_URL; ?>/user/volunteer.php" 
                                       class="inline-flex items-center gap-2 bg-success text-white px-4 py-2 rounded-lg hover:bg-green-700 transition text-sm font-semibold">
                                        <i class="fa-solid fa-hand-holding-heart"></i> Volunteer Now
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
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-7xl mx-auto">
                <?php
                try {
                    // Fetch only 3 most recent charity updates
                    $updates = $pdo->query("SELECT * FROM charity_updates WHERE archived = 0 ORDER BY created_at DESC LIMIT 3");
                    $updatesList = $updates->fetchAll();
                    
                    if (count($updatesList) > 0) {
                        foreach($updatesList as $up) { 
                            // Check if update has a cover image
                            $hasCoverImage = !empty($up['image']);
                            $isUrl = false;
                            
                            if ($hasCoverImage) {
                                // Check if it's a URL or file path
                                $isUrl = filter_var($up['image'], FILTER_VALIDATE_URL);
                            }
                            ?>
                            <div class="bg-white shadow-lg rounded-lg overflow-hidden hover:shadow-xl transition">
                                <?php if($hasCoverImage): ?>
                                    <?php if($isUrl): ?>
                                        <img src="<?php echo htmlspecialchars($up['image']); ?>" 
                                             class="w-full h-48 object-cover" 
                                             alt="<?php echo htmlspecialchars($up['title']); ?>">
                                    <?php else: ?>
                                        <img src="<?php echo SITE_URL; ?>/uploads/updates/<?php echo htmlspecialchars($up['image']); ?>" 
                                             class="w-full h-48 object-cover" 
                                             alt="<?php echo htmlspecialchars($up['title']); ?>">
                                    <?php endif; ?>
                                <?php endif; ?>
                                <div class="p-6">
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
                        <div class="col-span-3 text-center py-12">
                            <i class="fa-solid fa-inbox text-slate-300 text-6xl mb-4"></i>
                            <p class="text-slate-500 text-lg">No updates available at the moment.</p>
                        </div>
                    <?php }
                } catch (PDOException $e) {
                    error_log("Landing page updates error: " . $e->getMessage());
                    ?>
                    <div class="col-span-3 text-center py-12">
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
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}

/* Remove uppercase transformation from event titles */
.fc-event-title {
    text-transform: none !important;
    font-weight: 600;
    font-size: 0.8125rem;
    line-height: 1.3;
    letter-spacing: -0.01em;
}

/* Event styling - Enhanced */
.fc-event {
    border: none !important;
    padding: 4px 8px;
    border-radius: 0.5rem;
    cursor: pointer;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08), 0 1px 2px rgba(0, 0, 0, 0.06);
    font-weight: 500;
    background: linear-gradient(135deg, var(--fc-event-bg-color) 0%, var(--fc-event-bg-color) 100%);
}

.fc-event:hover {
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px) scale(1.02);
    z-index: 100;
}

.fc-event:active {
    transform: translateY(-1px) scale(1.01);
}

/* Calendar header toolbar */
.fc-toolbar {
    margin-bottom: 1.5rem !important;
    padding: 0.5rem;
    background: linear-gradient(to bottom, #F8FAFC, #FFFFFF);
    border-radius: 1rem;
    border: 1px solid #E2E8F0;
}

/* Calendar header buttons - Enhanced with Tailwind-like styling */
.fc-button {
    background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%) !important;
    border: none !important;
    text-transform: capitalize !important;
    font-weight: 600 !important;
    padding: 0.625rem 1.25rem !important;
    border-radius: 0.75rem !important;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
    box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.25), 0 2px 4px -2px rgba(59, 130, 246, 0.2) !important;
    letter-spacing: 0.025em;
    font-size: 0.9375rem !important;
}

.fc-button:hover:not(:disabled) {
    background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%) !important;
    transform: translateY(-2px);
    box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.35), 0 4px 6px -4px rgba(59, 130, 246, 0.3) !important;
}

.fc-button:active:not(:disabled) {
    background: linear-gradient(135deg, #1D4ED8 0%, #1E40AF 100%) !important;
    transform: translateY(0);
    box-shadow: 0 2px 4px -1px rgba(59, 130, 246, 0.2) !important;
}

.fc-button-primary:disabled {
    background: linear-gradient(135deg, #D1D5DB 0%, #9CA3AF 100%) !important;
    opacity: 0.5;
    cursor: not-allowed;
    box-shadow: none !important;
}

.fc-button-active {
    background: linear-gradient(135deg, #1D4ED8 0%, #1E40AF 100%) !important;
    box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.2) !important;
}

/* Today button - Enhanced */
.fc-today-button {
    background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important;
    border: none !important;
    box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.25), 0 2px 4px -2px rgba(16, 185, 129, 0.2) !important;
}

.fc-today-button:hover:not(:disabled) {
    background: linear-gradient(135deg, #059669 0%, #047857 100%) !important;
    box-shadow: 0 10px 15px -3px rgba(16, 185, 129, 0.35), 0 4px 6px -4px rgba(16, 185, 129, 0.3) !important;
}

.fc-today-button:active:not(:disabled) {
    background: linear-gradient(135deg, #047857 0%, #065F46 100%) !important;
}

/* Calendar title - Enhanced */
.fc-toolbar-title {
    font-size: 1.875rem !important;
    font-weight: 700 !important;
    color: #0F172A;
    letter-spacing: -0.02em;
    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
}

/* Today's date highlight - Enhanced */
.fc-day-today {
    background: linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%) !important;
    position: relative;
}

.fc-day-today::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #3B82F6, #2563EB);
    border-radius: 0.25rem 0.25rem 0 0;
}

/* Day headers - Enhanced */
.fc-col-header-cell {
    background: linear-gradient(to bottom, #F1F5F9, #F8FAFC);
    font-weight: 700;
    color: #334155;
    padding: 1rem 0;
    text-transform: uppercase;
    font-size: 0.75rem;
    letter-spacing: 0.05em;
    border-bottom: 2px solid #E2E8F0;
}

/* Day cells - Enhanced */
.fc-daygrid-day {
    transition: background-color 0.2s ease;
}

.fc-daygrid-day:hover {
    background-color: #F8FAFC;
}

/* Day numbers - Enhanced */
.fc-daygrid-day-number {
    color: #475569;
    font-weight: 600;
    padding: 0.625rem;
    font-size: 0.9375rem;
    transition: all 0.2s ease;
}

.fc-day-today .fc-daygrid-day-number {
    color: #3B82F6;
    font-weight: 700;
    background: white;
    border-radius: 0.5rem;
    width: 2rem;
    height: 2rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 4px rgba(59, 130, 246, 0.15);
}

/* More link styling - Enhanced */
.fc-more-link {
    color: #3B82F6 !important;
    font-weight: 600;
    font-size: 0.8125rem;
    padding: 0.25rem 0.5rem;
    border-radius: 0.375rem;
    transition: all 0.2s ease;
}

.fc-more-link:hover {
    color: #2563EB !important;
    background-color: #EFF6FF;
    text-decoration: none;
}

/* List view styling - Enhanced */
.fc-list-event:hover td {
    background: linear-gradient(to right, #F1F5F9, #F8FAFC) !important;
    cursor: pointer;
}

.fc-list-event-title {
    text-transform: none !important;
    font-weight: 600;
}

.fc-list-day-cushion {
    background: linear-gradient(to bottom, #F8FAFC, #FFFFFF);
    font-weight: 700;
    color: #334155;
}

/* Grid borders - Enhanced */
.fc-theme-standard td,
.fc-theme-standard th {
    border-color: #E2E8F0 !important;
}

.fc-theme-standard .fc-scrollgrid {
    border-color: #E2E8F0 !important;
    border-radius: 0.75rem;
    overflow: hidden;
}

/* Popover for more events - Enhanced */
.fc-more-popover {
    border-radius: 0.75rem !important;
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1) !important;
    border: 1px solid #E2E8F0 !important;
}

.fc-more-popover .fc-popover-header {
    background: linear-gradient(135deg, #3B82F6, #2563EB) !important;
    color: white !important;
    font-weight: 700;
    padding: 0.75rem 1rem;
}

/* Week view time axis */
.fc-timegrid-axis {
    background-color: #F8FAFC;
    font-weight: 600;
    color: #64748B;
}

/* Current time indicator */
.fc-timegrid-now-indicator-line {
    border-color: #EF4444 !important;
    border-width: 2px !important;
}

.fc-timegrid-now-indicator-arrow {
    border-color: #EF4444 !important;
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

/* Responsive adjustments - Enhanced */
@media (max-width: 768px) {
    .fc-toolbar {
        flex-direction: column;
        gap: 0.75rem;
        padding: 0.75rem;
    }
    
    .fc-toolbar-title {
        font-size: 1.5rem !important;
        margin-bottom: 0.5rem;
    }
    
    .fc-button {
        font-size: 0.875rem !important;
        padding: 0.5rem 1rem !important;
        width: 100%;
        justify-content: center;
    }
    
    .fc-toolbar-chunk {
        width: 100%;
    }
    
    .fc-toolbar-chunk:last-child {
        display: flex;
        gap: 0.5rem;
    }
    
    .fc-toolbar-chunk:last-child .fc-button {
        flex: 1;
    }
    
    #calendar {
        padding: 1rem !important;
    }
    
    .fc-col-header-cell {
        font-size: 0.6875rem;
        padding: 0.75rem 0;
    }
    
    .fc-daygrid-day-number {
        font-size: 0.875rem;
        padding: 0.5rem;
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
                <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent pointer-events-none"></div>
            </div>
            <button onclick="closeEventModal()" 
                    class="absolute top-4 right-4 bg-white/10 backdrop-blur-md hover:bg-white/20 text-white rounded-full w-10 h-10 flex items-center justify-center transition-all hover:scale-110 shadow-lg z-50 cursor-pointer">
                <i class="fa-solid fa-times text-lg"></i>
            </button>
            <div class="absolute bottom-0 left-0 right-0 p-6 pointer-events-none">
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
        'completed': '<span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 text-slate-700 rounded-lg text-xs font-bold uppercase tracking-wide"><i class="fa-solid fa-check-circle"></i> Completed</span>'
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
        // Determine initial view based on screen size BEFORE rendering
        const isMobile = window.innerWidth < 768;
        const initialView = isMobile ? 'listWeek' : 'dayGridMonth';
        
        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: initialView,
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
            // Responsive behavior - only change view on actual resize, not initial load
            windowResize: function(view) {
                const currentWidth = window.innerWidth;
                const currentView = calendar.view.type;
                
                if (currentWidth < 768 && currentView !== 'listWeek') {
                    calendar.changeView('listWeek');
                } else if (currentWidth >= 768 && currentView === 'listWeek') {
                    calendar.changeView('dayGridMonth');
                }
            }
        });
        
        // Render calendar only once with correct initial view
        calendar.render();
    }
});
</script>

<?php include '../templates/footer.php'; ?>
