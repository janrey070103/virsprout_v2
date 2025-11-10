<?php
// User Updates & Announcements View
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/user_auth.php'; // Secure authentication check - blocks admins

// Fetch active updates (non-archived) chronologically
try {
    $stmt = $pdo->query(
        "SELECT * FROM charity_updates 
         WHERE archived = 0 
         ORDER BY date_posted DESC"
    );
    $updates = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Updates fetch error: " . $e->getMessage());
    $updates = [];
}

include '../templates/header.php';
include '../templates/nav_user.php';
?>

<section class="p-6 bg-gradient-to-br from-slate-50 to-blue-50 min-h-screen">
    <!-- Page Header -->
    <div class="max-w-6xl mx-auto mb-8">
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-primary mb-3">
                <i class="fa-solid fa-newspaper"></i> Latest Updates & Announcements
            </h1>
            <p class="text-lg text-slate-600">Stay informed about our charity activities and donation drives</p>
        </div>
    </div>

    <!-- Updates Feed -->
    <div class="max-w-5xl mx-auto space-y-6">
        <?php if (empty($updates)): ?>
            <div class="bg-white rounded-xl shadow-md p-12 text-center">
                <i class="fa-solid fa-inbox text-6xl text-slate-300 mb-4"></i>
                <h3 class="text-xl font-semibold text-slate-700 mb-2">No Updates Yet</h3>
                <p class="text-slate-500">Check back soon for the latest news and announcements!</p>
            </div>
        <?php else: ?>
            <?php foreach ($updates as $update): ?>
                <article class="bg-white rounded-xl shadow-md hover:shadow-lg transition-shadow overflow-hidden">
                    <!-- Update Header -->
                    <div class="bg-gradient-to-r from-primary to-blue-600 text-white p-6">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <h2 class="text-2xl font-bold mb-2"><?= htmlspecialchars($update['title']) ?></h2>
                                <div class="flex items-center gap-4 text-sm opacity-90">
                                    <span>
                                        <i class="fa-solid fa-user-shield"></i> 
                                        <?= htmlspecialchars($update['author_name']) ?>
                                    </span>
                                    <span>
                                        <i class="fa-solid fa-calendar"></i> 
                                        <?= date('F d, Y', strtotime($update['date_posted'])) ?>
                                    </span>
                                    <span>
                                        <i class="fa-solid fa-clock"></i> 
                                        <?= date('g:i A', strtotime($update['date_posted'])) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Update Body -->
                    <div class="p-6">
                        <!-- Image -->
                        <?php if ($update['image']): ?>
                            <div class="mb-6">
                                <img src="<?= SITE_URL ?>/uploads/updates/<?= htmlspecialchars($update['image']) ?>" 
                                     alt="<?= htmlspecialchars($update['title']) ?>"
                                     class="w-full h-96 object-cover rounded-lg shadow-md">
                            </div>
                        <?php endif; ?>

                        <!-- Content -->
                        <div class="prose max-w-none mb-6">
                            <div class="text-slate-700 leading-relaxed whitespace-pre-line">
                                <?= nl2br(htmlspecialchars($update['content'])) ?>
                            </div>
                        </div>

                        <!-- Attachment -->
                        <?php if ($update['attachment']): ?>
                            <div class="bg-slate-50 border-l-4 border-primary p-4 rounded">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <i class="fa-solid fa-paperclip text-primary text-2xl"></i>
                                        <div>
                                            <p class="font-semibold text-slate-700">Attachment</p>
                                            <p class="text-sm text-slate-500"><?= htmlspecialchars($update['attachment']) ?></p>
                                        </div>
                                    </div>
                                    <a href="<?= SITE_URL ?>/uploads/updates/<?= htmlspecialchars($update['attachment']) ?>" 
                                       download
                                       class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition font-semibold">
                                        <i class="fa-solid fa-download"></i> Download
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Update Footer -->
                    <div class="bg-slate-50 px-6 py-4 border-t border-slate-200">
                        <div class="flex items-center justify-between text-sm text-slate-500">
                            <span>
                                <i class="fa-solid fa-info-circle"></i> 
                                Posted <?= date('M d, Y \a\t g:i A', strtotime($update['date_posted'])) ?>
                            </span>
                            <?php if ($update['updated_at'] && $update['updated_at'] != $update['created_at']): ?>
                                <span>
                                    <i class="fa-solid fa-edit"></i> 
                                    Last updated <?= date('M d, Y', strtotime($update['updated_at'])) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Scroll to Top Button -->
    <button id="scrollTop" 
            onclick="window.scrollTo({top: 0, behavior: 'smooth'})" 
            class="fixed bottom-6 right-6 bg-primary text-white p-4 rounded-full shadow-lg hover:bg-blue-700 transition opacity-0 invisible">
        <i class="fa-solid fa-arrow-up text-xl"></i>
    </button>
</section>

<script>
// Show/hide scroll to top button
window.addEventListener('scroll', function() {
    const scrollTop = document.getElementById('scrollTop');
    if (window.scrollY > 300) {
        scrollTop.classList.remove('opacity-0', 'invisible');
    } else {
        scrollTop.classList.add('opacity-0', 'invisible');
    }
});
</script>

<?php include '../templates/footer_user.php'; ?>
