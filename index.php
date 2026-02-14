<?php
require_once __DIR__ . '/includes/respondent_auth.php';

// Set view first
$view = $_GET['view'] ?? 'home';
$allowedViews = ['home', 'projects', 'benefits', 'about', 'research', 'faq'];
if (!in_array($view, $allowedViews, true)) {
    $view = 'home';
}

// Fetch campaigns from database if viewing projects
$campaigns = [];
if ($view === 'home' || $view === 'projects') {
    try {
        require_once __DIR__ . '/database/db_connection.php';
        $db = getDB();
        
        // Get active campaigns with question count - simplified query first
        $stmt = $db->prepare("
            SELECT c.*, 
                   COALESCE((SELECT COUNT(*) FROM campaign_questions cq WHERE cq.campaign_id = c.id), 0) as question_count,
                   COALESCE((SELECT COUNT(*) FROM campaign_recipients cr WHERE cr.campaign_id = c.id), 0) as applicant_count
            FROM campaigns c 
            WHERE c.status = 'active'
            ORDER BY c.created_at DESC
            LIMIT 6
        ");
        $stmt->execute();
        $campaigns = $stmt->fetchAll();
        
        // Debug logging
        error_log("Campaigns query executed. Found: " . count($campaigns) . " campaigns");
        
    } catch (Exception $e) {
        error_log('Campaign fetch error in index.php: ' . $e->getMessage());
        $campaigns = [];
        
        // Try simpler fallback query
        try {
            $stmt = $db->prepare("SELECT * FROM campaigns WHERE status = 'active' ORDER BY created_at DESC LIMIT 6");
            $stmt->execute();
            $campaigns = $stmt->fetchAll();
            
            // Add default values for missing fields
            foreach ($campaigns as &$campaign) {
                $campaign['question_count'] = 0;
                $campaign['applicant_count'] = 0;
            }
            
            error_log("Fallback query executed. Found: " . count($campaigns) . " campaigns");
            
        } catch (Exception $e2) {
            error_log('Fallback campaign query also failed: ' . $e2->getMessage());
            $campaigns = [];
        }
    }
}

$pageTitles = [
    'home' => 'Sparrow Research Limited - Get Paid for Your Opinions',
    'projects' => 'Current Projects - Sparrow Research Limited',
    'benefits' => 'Benefits - Sparrow Research Limited',
    'about' => 'About Us - Sparrow Research Limited',
    'research' => 'Research Types - Sparrow Research Limited',
    'faq' => 'FAQ - Sparrow Research Limited',
];
$pageTitle = $pageTitles[$view] ?? $pageTitles['home'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
        /* Smooth scrolling */
        html {
            scroll-behavior: smooth;
        }
        /* Custom animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }
        /* Mobile menu */
        .mobile-menu {
            display: none;
        }
        @media (max-width: 768px) {
            .desktop-menu {
                display: none;
            }
            .mobile-menu {
                display: block;
            }
        }
        /* Hover effects */
        .project-card {
            transition: all 0.3s ease;
        }
        .project-card:hover {
            transform: translateY(-5px);
        }
        /* Gradient text */
        .gradient-text {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        /* Dropdown menu */
        .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            margin-top: 0.5rem;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            min-width: 180px;
            z-index: 50;
        }
        .dropdown-menu.show {
            display: block;
        }
        .dropdown-menu a {
            display: block;
            padding: 0.75rem 1rem;
            color: #374151;
            text-decoration: none;
            transition: background-color 0.2s;
        }
        .dropdown-menu a:hover {
            background-color: #f3f4f6;
        }
        .dropdown-menu a:first-child {
            border-top-left-radius: 0.5rem;
            border-top-right-radius: 0.5rem;
        }
        .dropdown-menu a:last-child {
            border-bottom-left-radius: 0.5rem;
            border-bottom-right-radius: 0.5rem;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white shadow-sm sticky top-0 z-50">
        <nav class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <a href="index.php" class="text-2xl font-bold text-blue-600 hover:text-blue-700 transition">Sparrow Research Limited</a>
                <!-- Desktop Menu -->
                <div class="desktop-menu flex items-center space-x-6">
                    <a href="index.php?view=projects"
                       class="<?php echo $view === 'projects' ? 'text-blue-600 font-semibold' : 'text-gray-700 hover:text-blue-600 transition font-medium'; ?>"
                       <?php echo $view === 'projects' ? 'aria-current="page"' : ''; ?>>Current Projects</a>
                    <a href="index.php?view=benefits"
                       class="<?php echo $view === 'benefits' ? 'text-blue-600 font-semibold' : 'text-gray-700 hover:text-blue-600 transition font-medium'; ?>"
                       <?php echo $view === 'benefits' ? 'aria-current="page"' : ''; ?>>Benefits</a>
                    <a href="index.php?view=about"
                       class="<?php echo $view === 'about' ? 'text-blue-600 font-semibold' : 'text-gray-700 hover:text-blue-600 transition font-medium'; ?>"
                       <?php echo $view === 'about' ? 'aria-current="page"' : ''; ?>>About Us</a>
                    <a href="index.php?view=research"
                       class="<?php echo $view === 'research' ? 'text-blue-600 font-semibold' : 'text-gray-700 hover:text-blue-600 transition font-medium'; ?>"
                       <?php echo $view === 'research' ? 'aria-current="page"' : ''; ?>>Research</a>
                    <a href="index.php?view=faq"
                       class="<?php echo $view === 'faq' ? 'text-blue-600 font-semibold' : 'text-gray-700 hover:text-blue-600 transition font-medium'; ?>"
                       <?php echo $view === 'faq' ? 'aria-current="page"' : ''; ?>>FAQ</a>
                    <?php
                    if (isRespondentLoggedIn()):
                        $respondent = getCurrentRespondent();
                    ?>
                        <div class="relative group">
                            <a href="profile.php" class="flex items-center text-gray-700 hover:text-blue-600 transition font-medium">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                                My Profile
                            </a>
                        </div>
                        <a href="logout.php" class="text-gray-700 hover:text-blue-600 transition font-medium">Logout</a>
                    <?php else: ?>
                        <div class="relative">
                            <button id="userMenuBtn" class="flex items-center text-gray-700 hover:text-blue-600 transition font-medium">
                                <span class="mr-2">Register / Log in</span>
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                            </button>
                            <div id="userMenu" class="dropdown-menu">
                                <a href="signup.php">Register</a>
                                <a href="login.php">Log in</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <!-- Mobile Menu Button -->
                <button id="mobileMenuBtn" class="mobile-menu md:hidden text-gray-700 hover:text-blue-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
            </div>
            <!-- Mobile Menu Dropdown -->
            <div id="mobileMenu" class="mobile-menu hidden md:hidden mt-4 pb-4 border-t border-gray-200">
                <div class="flex flex-col space-y-3 pt-4">
                    <a href="index.php?view=projects"
                       class="<?php echo $view === 'projects' ? 'text-blue-600 font-semibold' : 'text-gray-700 hover:text-blue-600 transition font-medium'; ?>"
                       <?php echo $view === 'projects' ? 'aria-current="page"' : ''; ?>>Current Projects</a>
                    <a href="index.php?view=benefits"
                       class="<?php echo $view === 'benefits' ? 'text-blue-600 font-semibold' : 'text-gray-700 hover:text-blue-600 transition font-medium'; ?>"
                       <?php echo $view === 'benefits' ? 'aria-current="page"' : ''; ?>>Benefits</a>
                    <a href="index.php?view=about"
                       class="<?php echo $view === 'about' ? 'text-blue-600 font-semibold' : 'text-gray-700 hover:text-blue-600 transition font-medium'; ?>"
                       <?php echo $view === 'about' ? 'aria-current="page"' : ''; ?>>About Us</a>
                    <a href="index.php?view=research"
                       class="<?php echo $view === 'research' ? 'text-blue-600 font-semibold' : 'text-gray-700 hover:text-blue-600 transition font-medium'; ?>"
                       <?php echo $view === 'research' ? 'aria-current="page"' : ''; ?>>Research</a>
                    <a href="index.php?view=faq"
                       class="<?php echo $view === 'faq' ? 'text-blue-600 font-semibold' : 'text-gray-700 hover:text-blue-600 transition font-medium'; ?>"
                       <?php echo $view === 'faq' ? 'aria-current="page"' : ''; ?>>FAQ</a>
                    <?php
                    if (isRespondentLoggedIn()):
                    ?>
                        <a href="profile.php" class="text-gray-700 hover:text-blue-600 transition font-medium">My Profile</a>
                        <a href="logout.php" class="text-gray-700 hover:text-blue-600 transition font-medium">Logout</a>
                    <?php else: ?>
                        <a href="signup.php" class="text-gray-700 hover:text-blue-600 transition font-medium">Register</a>
                        <a href="login.php" class="text-gray-700 hover:text-blue-600 transition font-medium">Log in</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <?php if ($view === 'home'): ?>
    <!-- Hero Section -->
    <section class="bg-gradient-to-r from-blue-600 via-blue-700 to-blue-800 text-white py-24 relative overflow-hidden">
        <div class="absolute inset-0 opacity-10">
            <div class="absolute top-0 left-0 w-96 h-96 bg-white rounded-full -translate-x-1/2 -translate-y-1/2"></div>
            <div class="absolute bottom-0 right-0 w-96 h-96 bg-white rounded-full translate-x-1/2 translate-y-1/2"></div>
        </div>
        <div class="container mx-auto px-4 text-center relative z-10">
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold mb-6 fade-in-up">Welcome to Sparrow Research Limited!</h1>
            <p class="text-lg md:text-xl mb-10 text-blue-100 max-w-3xl mx-auto fade-in-up">We specialise in organising market research focus groups for companies wishing to obtain consumer views and opinions from people in the Nottingham &amp; Derby area. Would you like to be paid for your opinions?</p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center items-center fade-in-up">
                <?php if (!isRespondentLoggedIn()): ?>
                    <a href="signup.php" class="bg-white text-blue-600 px-8 py-4 rounded-lg text-lg font-semibold hover:bg-gray-100 transition shadow-xl hover:shadow-2xl transform hover:-translate-y-1">Get Started Free</a>
                <?php endif; ?>
                <a href="index.php?view=projects" class="bg-blue-500 bg-opacity-20 text-white border-2 border-white px-8 py-4 rounded-lg text-lg font-semibold hover:bg-opacity-30 transition">View Projects</a>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="py-12 bg-white border-b border-gray-200">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
                <div>
                    <div class="text-4xl font-bold text-blue-600 mb-2">£50+</div>
                    <div class="text-gray-600 text-sm md:text-base">Average Payment</div>
                </div>
                <div>
                    <div class="text-4xl font-bold text-blue-600 mb-2">10K+</div>
                    <div class="text-gray-600 text-sm md:text-base">Active Members</div>
                </div>
                <div>
                    <div class="text-4xl font-bold text-blue-600 mb-2">500+</div>
                    <div class="text-gray-600 text-sm md:text-base">Studies Monthly</div>
                </div>
                <div>
                    <div class="text-4xl font-bold text-blue-600 mb-2">3 Min</div>
                    <div class="text-gray-600 text-sm md:text-base">Quick Register</div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section class="py-16 bg-white">
        <div class="container mx-auto px-4">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold mb-4 text-gray-800">How does it work?</h2>
                <p class="text-gray-600 max-w-2xl mx-auto">Getting started is simple. Follow these three easy steps to begin earning money for your opinions.</p>
            </div>
            <div class="grid md:grid-cols-3 gap-8 max-w-5xl mx-auto">
                <div class="text-center p-8 bg-gradient-to-br from-blue-50 to-white rounded-xl border border-blue-100 hover:shadow-lg transition">
                    <div class="bg-blue-600 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg">
                        <span class="text-3xl font-bold text-white">1</span>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-gray-800">Register</h3>
                    <p class="text-gray-600 leading-relaxed">Complete our simple online questionnaire - it takes about 3 minutes to enter your details. No credit card required.</p>
                </div>
                <div class="text-center p-8 bg-gradient-to-br from-blue-50 to-white rounded-xl border border-blue-100 hover:shadow-lg transition">
                    <div class="bg-blue-600 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg">
                        <span class="text-3xl font-bold text-white">2</span>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-gray-800">Get Invited</h3>
                    <p class="text-gray-600 leading-relaxed">We'll start sending you invitations to focus groups and research studies. The more you tell us about your interests, the easier it is for us to match you with relevant opportunities.</p>
                </div>
                <div class="text-center p-8 bg-gradient-to-br from-blue-50 to-white rounded-xl border border-blue-100 hover:shadow-lg transition">
                    <div class="bg-blue-600 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg">
                        <span class="text-3xl font-bold text-white">3</span>
                    </div>
                    <h3 class="text-xl font-semibold mb-3 text-gray-800">Participate & Earn</h3>
                    <p class="text-gray-600 leading-relaxed">Take part in focus groups and market research studies in the Nottingham &amp; Derby area. Get paid for sharing your opinions and helping companies understand consumer views!</p>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($view === 'home' || $view === 'benefits'): ?>
    <!-- Benefits Section -->
    <section id="benefits" class="py-16 bg-gradient-to-br from-gray-50 to-blue-50">
        <div class="container mx-auto px-4">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold mb-4 text-gray-800">Why Choose Us?</h2>
                <p class="text-gray-600 max-w-2xl mx-auto">Discover the many benefits of becoming a Market Research Respondent with Sparrow Research Limited.</p>
            </div>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6 max-w-6xl mx-auto">
                <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition">
                    <div class="text-blue-600 text-3xl mb-4">💰</div>
                    <h3 class="text-xl font-semibold mb-3 text-gray-800">Earn Extra Income</h3>
                    <p class="text-gray-600">Get paid £1-£100+ for sharing your opinions. Payments are made quickly and securely.</p>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition">
                    <div class="text-blue-600 text-3xl mb-4">🎯</div>
                    <h3 class="text-xl font-semibold mb-3 text-gray-800">Relevant Opportunities</h3>
                    <p class="text-gray-600">We match you with studies that fit your interests and demographics.</p>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition">
                    <div class="text-blue-600 text-3xl mb-4">⏰</div>
                    <h3 class="text-xl font-semibold mb-3 text-gray-800">Flexible Schedule</h3>
                    <p class="text-gray-600">Choose studies that fit your schedule. Many can be done from home.</p>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition">
                    <div class="text-blue-600 text-3xl mb-4">🔒</div>
                    <h3 class="text-xl font-semibold mb-3 text-gray-800">Data Protection</h3>
                    <p class="text-gray-600">GDPR compliant. Your data is secure and never sold to third parties.</p>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition">
                    <div class="text-blue-600 text-3xl mb-4">💬</div>
                    <h3 class="text-xl font-semibold mb-3 text-gray-800">Make Your Voice Heard</h3>
                    <p class="text-gray-600">Influence products and services that matter to you and your community.</p>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition">
                    <div class="text-blue-600 text-3xl mb-4">📱</div>
                    <h3 class="text-xl font-semibold mb-3 text-gray-800">Easy to Use</h3>
                    <p class="text-gray-600">Simple sign-up process and user-friendly platform. No technical skills needed.</p>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($view === 'home' || $view === 'projects'): ?>
    <?php if ($view === 'home' || $view === 'projects'): ?>
    <!-- Current Projects -->
    <section id="current-projects" class="py-16 bg-gray-50">
        <div class="container mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-12 text-gray-800">Current Projects</h2>
            
            <!-- Debug info (remove in production) -->
            <?php if (isset($_GET['debug'])): ?>
                <div style="background: #f0f0f0; padding: 10px; margin-bottom: 20px; border: 1px solid #ccc;">
                    <strong>Debug Info:</strong><br>
                    View: <?php echo htmlspecialchars($view); ?><br>
                    Campaigns found: <?php echo count($campaigns); ?><br>
                    <?php if (!empty($campaigns)): ?>
                        First campaign: <?php echo htmlspecialchars($campaigns[0]['name']); ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php if (empty($campaigns)): ?>
                <!-- No campaigns available -->
                <div class="text-center py-12">
                    <div class="text-6xl mb-4">🔍</div>
                    <h3 class="text-xl font-semibold text-gray-700 mb-2">No Active Studies</h3>
                    <p class="text-gray-600 mb-6">There are currently no active research studies available. New opportunities are added regularly.</p>
                    <?php if (!isRespondentLoggedIn()): ?>
                        <a href="signup.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition">
                            Register to Get Notified
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($campaigns as $campaign): ?>
                        <!-- Campaign Card -->
                        <div class="bg-white rounded-lg shadow-md p-6 project-card border border-gray-100">
                            <div class="flex justify-between items-start mb-4">
                                <?php if (!empty($campaign['campaign_type'])): ?>
                                    <span class="bg-green-100 text-green-800 text-xs font-semibold px-3 py-1 rounded-full">
                                        <?php echo htmlspecialchars($campaign['campaign_type']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="bg-green-100 text-green-800 text-xs font-semibold px-3 py-1 rounded-full">
                                        Active Study
                                    </span>
                                <?php endif; ?>
                                
                                <?php if (!empty($campaign['location'])): ?>
                                    <span class="text-gray-500 text-sm flex items-center">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        </svg>
                                        <?php echo htmlspecialchars($campaign['location']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-gray-500 text-sm flex items-center">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        </svg>
                                        UK Research
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <h3 class="text-xl font-semibold mb-3 text-gray-800">
                                <?php echo htmlspecialchars($campaign['name']); ?>
                            </h3>
                            
                            <div class="space-y-2 text-sm text-gray-600 mb-4">
                                <?php if (!empty($campaign['campaign_date'])): ?>
                                    <p class="flex items-center">
                                        <svg class="w-4 h-4 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                        </svg>
                                        <strong>Date:</strong> <?php echo date('d/m/y', strtotime($campaign['campaign_date'])); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <?php if (!empty($campaign['duration_minutes'])): ?>
                                    <p class="flex items-center">
                                        <svg class="w-4 h-4 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <strong>Duration:</strong> <?php echo $campaign['duration_minutes']; ?> minutes
                                    </p>
                                <?php endif; ?>
                                
                                <?php if (!empty($campaign['payment_amount'])): ?>
                                    <p class="flex items-center">
                                        <svg class="w-4 h-4 mr-2 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                        </svg>
                                        <strong>Payment:</strong> £<?php echo number_format($campaign['payment_amount'], 0); ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (isRespondentLoggedIn()): ?>
                                <a href="apply.php?id=<?php echo $campaign['id']; ?>"
                                   class="block w-full bg-blue-600 text-white text-center py-3 rounded-lg hover:bg-blue-700 transition font-semibold">
                                    Apply Now →
                                </a>
                            <?php else: ?>
                                <a href="login.php?redirect=apply.php?id=<?php echo $campaign['id']; ?>"
                                   class="block w-full bg-blue-600 text-white text-center py-3 rounded-lg hover:bg-blue-700 transition font-semibold">
                                    Login to Apply →
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if (count($campaigns) >= 6): ?>
                    <div class="text-center mt-8">
                        <p class="text-gray-600 mb-4">Showing latest 6 studies. More opportunities available after registration.</p>
                        <?php if (!isRespondentLoggedIn()): ?>
                            <a href="signup.php" class="bg-blue-600 text-white px-8 py-3 rounded-lg hover:bg-blue-700 transition inline-block">
                                Register to See All Studies
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>
    <?php endif; ?>

    <?php if ($view === 'home'): ?>
    <!-- What's In It For Me -->
    <section class="py-16 bg-white">
        <div class="container mx-auto px-4">
            <div class="max-w-3xl mx-auto text-center">
                <h2 class="text-3xl font-bold mb-6 text-gray-800">What's in it for me?</h2>
                <p class="text-lg text-gray-600 mb-8">
                    Have a little free time to spare? Interested in giving your views on products and services? Register with us and become a Market Research Respondent! You will have to complete an on-line questionnaire which will take about 3 minutes. Market research is a great way to get your thoughts heard and really make a difference to the way brands evaluate their products and services.
                </p>
                <?php if (!isRespondentLoggedIn()): ?>
                    <a href="signup.php" class="bg-blue-600 text-white px-8 py-4 rounded-lg text-lg font-semibold hover:bg-blue-700 transition inline-block">Register now</a>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($view === 'home' || $view === 'about'): ?>
    <!-- About Us -->
    <section id="about" class="py-16 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="max-w-4xl mx-auto">
                <h2 class="text-3xl font-bold text-center mb-12 text-gray-800">Who Are We?</h2>
                <div class="bg-white rounded-lg shadow-md p-8">
                    <p class="text-lg text-gray-700 mb-6">
                        We specialise in organising market research focus groups for companies wishing to obtain consumer views and opinions from people in the Nottingham &amp; Derby area.
                    </p>
                    <p class="text-lg text-gray-700 mb-6">
                        We are dedicated to gathering opinions for brands, helping them better understand their consumers. We organise market research user groups and help companies find respondents who fit specific criteria.
                    </p>
                    <div class="bg-blue-50 border-l-4 border-blue-600 p-4 mb-6">
                        <p class="text-gray-700">
                            <strong>Important:</strong> To become a respondent with Sparrow Research Limited, you must not be registered with any other market research company in Nottingham or the surrounding area. Multi-registered respondents will be immediately removed from all databases in the area.
                        </p>
                    </div>
                    <p class="text-lg text-gray-700">
                        We understand the value of data, and the importance of data protection. We use cookies to operate our website and are committed to GDPR compliance. We share your data with our clients only to ensure that suitable participants are selected for our client's research projects.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section class="py-16 bg-white">
        <div class="container mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-12 text-gray-800">What People Say</h2>
            <div class="grid md:grid-cols-3 gap-6">
                <div class="bg-gray-50 rounded-lg p-6">
                    <p class="text-gray-700 mb-4 italic">"I would highly recommend this platform to my family and friends as they were honest and trustworthy. It was a very enjoyable experience!"</p>
                    <p class="font-semibold">— Katie, Administrator</p>
                </div>
                <div class="bg-gray-50 rounded-lg p-6">
                    <p class="text-gray-700 mb-4 italic">"I found it very interesting to take part in the research. You get to meet people and also make a contribution to society. I really enjoyed taking part."</p>
                    <p class="font-semibold">— Jim, Retail Manager</p>
                </div>
                <div class="bg-gray-50 rounded-lg p-6">
                    <p class="text-gray-700 mb-4 italic">"The experience was fun, relaxed and interesting! The process was well organised and answered any questions I had. Definitely want to do more studies!"</p>
                    <p class="font-semibold">— Lewis, Architect</p>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($view === 'home'): ?>
    <!-- Payment Information Section -->
    <section class="py-16 bg-white">
        <div class="container mx-auto px-4">
            <div class="max-w-4xl mx-auto">
                <h2 class="text-3xl font-bold text-center mb-12 text-gray-800">How You Get Paid</h2>
                <div class="grid md:grid-cols-2 gap-8">
                    <div class="bg-gradient-to-br from-green-50 to-white p-6 rounded-lg border border-green-100">
                        <div class="text-4xl mb-4">💳</div>
                        <h3 class="text-xl font-semibold mb-3 text-gray-800">Bank Transfer</h3>
                        <p class="text-gray-600">Most payments are made directly to your bank account within 7-14 days of completing a study.</p>
                    </div>
                    <div class="bg-gradient-to-br from-blue-50 to-white p-6 rounded-lg border border-blue-100">
                        <div class="text-4xl mb-4">🎁</div>
                        <h3 class="text-xl font-semibold mb-3 text-gray-800">Gift Vouchers</h3>
                        <p class="text-gray-600">Some studies offer gift vouchers for popular retailers like Amazon, Tesco, or M&S as an alternative.</p>
                    </div>
                </div>
                <div class="mt-8 bg-blue-50 border-l-4 border-blue-600 p-6 rounded">
                    <p class="text-gray-700"><strong>Payment Amounts:</strong> Payment varies by study type and duration. Online surveys typically pay £1-£20, while focus groups and product tests can pay £40-£100 or more. Healthcare professional studies often pay significantly more due to their specialized nature.</p>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($view === 'home' || $view === 'research'): ?>
    <!-- Research Types -->
    <section id="research" class="py-16 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold mb-4 text-gray-800">Research Types</h2>
                <p class="text-gray-600 max-w-3xl mx-auto">We run a variety of studies in the Nottingham &amp; Derby area. Here are some of the research types you may be invited to.</p>
            </div>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6 max-w-6xl mx-auto">
                <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition border border-gray-100">
                    <div class="text-blue-600 text-3xl mb-4">🛒</div>
                    <h3 class="text-xl font-semibold mb-2 text-gray-800">Accompanied shopping</h3>
                    <p class="text-gray-600">Shop as you normally would while a researcher observes and asks a few questions to understand your decisions.</p>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition border border-gray-100">
                    <div class="text-blue-600 text-3xl mb-4">🏠</div>
                    <h3 class="text-xl font-semibold mb-2 text-gray-800">In-home interviews</h3>
                    <p class="text-gray-600">A relaxed, one-to-one interview at home to discuss products, services, or everyday experiences.</p>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition border border-gray-100">
                    <div class="text-blue-600 text-3xl mb-4">🌐</div>
                    <h3 class="text-xl font-semibold mb-2 text-gray-800">Online communities</h3>
                    <p class="text-gray-600">Take part over several days by completing short tasks, sharing opinions, and discussing with others online.</p>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition border border-gray-100">
                    <div class="text-blue-600 text-3xl mb-4">💬</div>
                    <h3 class="text-xl font-semibold mb-2 text-gray-800">Paid focus groups</h3>
                    <p class="text-gray-600">Join a small group discussion (in-person or online) moderated by a researcher. You’re paid for your time.</p>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition border border-gray-100">
                    <div class="text-blue-600 text-3xl mb-4">🎥</div>
                    <h3 class="text-xl font-semibold mb-2 text-gray-800">Remote user research interviews</h3>
                    <p class="text-gray-600">A video or phone interview from home, often involving showing how you use a product or service.</p>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition border border-gray-100">
                    <div class="text-blue-600 text-3xl mb-4">🧪</div>
                    <h3 class="text-xl font-semibold mb-2 text-gray-800">User experience testing</h3>
                    <p class="text-gray-600">Try websites, apps, or prototypes and share feedback on what’s clear, confusing, or helpful.</p>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($view === 'home' || $view === 'faq'): ?>
    <!-- FAQ Section -->
    <section id="faq" class="py-16 bg-gray-50">
        <div class="container mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-4 text-gray-800">Frequently Asked Questions</h2>
            <p class="text-center text-gray-600 mb-12 max-w-2xl mx-auto">Got questions? We've got answers. Here are some of the most common questions we receive.</p>
            <div class="max-w-3xl mx-auto space-y-4">
                <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition">
                    <h3 class="text-xl font-semibold mb-3 text-gray-800">What is paid market research?</h3>
                    <p class="text-gray-600 leading-relaxed">Paid market research involves sharing your opinions about products and services. Companies pay you for your time and feedback, usually in the form of cash or gift certificates. This helps businesses understand consumer needs and improve their offerings.</p>
                </div>
                <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition">
                    <h3 class="text-xl font-semibold mb-3 text-gray-800">How much can I earn?</h3>
                    <p class="text-gray-600 leading-relaxed">You can earn anywhere from £1 to £100 or more depending on the type of research. Online surveys typically pay £1-£20, focus groups pay £40-£80, and specialized studies (like healthcare professional research) can pay £100-£500+. Payment is usually made within 7-14 days.</p>
                </div>
                <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition">
                    <h3 class="text-xl font-semibold mb-3 text-gray-800">How long does it take to register?</h3>
                    <p class="text-gray-600 leading-relaxed">Our registration form takes no more than five minutes to complete. After signing up, we'll start sending you invitations to relevant studies via email. You can choose which studies you want to participate in.</p>
                </div>
                <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition">
                    <h3 class="text-xl font-semibold mb-3 text-gray-800">How is my data used?</h3>
                    <p class="text-gray-600 leading-relaxed">We are GDPR compliant and registered data controllers. We share your data with clients only to ensure suitable participants are selected for research projects. We never sell your data to third parties. You can update or delete your information at any time.</p>
                </div>
                <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition">
                    <h3 class="text-xl font-semibold mb-3 text-gray-800">Do I need any special qualifications?</h3>
                    <p class="text-gray-600 leading-relaxed">No special qualifications are needed for most studies. We're looking for people from all walks of life. Some studies may have specific requirements (like being a healthcare professional or having children), but these will be clearly stated in the invitation.</p>
                </div>
                <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition">
                    <h3 class="text-xl font-semibold mb-3 text-gray-800">Can I participate if I'm registered with another research company?</h3>
                    <p class="text-gray-600 leading-relaxed">No. To become a respondent with Sparrow Research Limited, you must not be registered with any other market research company in Nottingham or the surrounding area. Multi-registered respondents will be immediately removed from all databases in the area to maintain research integrity.</p>
                </div>
                <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition">
                    <h3 class="text-xl font-semibold mb-3 text-gray-800">What types of research can I participate in?</h3>
                    <p class="text-gray-600 leading-relaxed">We offer various types of research including online surveys, focus groups (both in-person and online), product testing, telephone interviews, online communities, and video diaries. You'll receive invitations based on your profile and interests.</p>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- CTA Section -->
    <?php if (!isRespondentLoggedIn()): ?>
        <?php if ($view === 'home'): ?>
        <section class="py-16 bg-blue-600 text-white">
            <div class="container mx-auto px-4 text-center">
                <h2 class="text-3xl font-bold mb-4">Ready to be paid for your opinions?</h2>
            <p class="text-xl mb-8 text-blue-100">Register with us and become a Market Research Respondent in the Nottingham &amp; Derby area</p>
                <a href="signup.php" class="bg-white text-blue-600 px-8 py-4 rounded-lg text-lg font-semibold hover:bg-gray-100 transition inline-block">Register Now</a>
            </div>
        </section>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Footer -->
    <footer class="bg-gray-800 text-gray-300 py-12">
        <div class="container mx-auto px-4">
            <div class="grid md:grid-cols-4 gap-8">
                <div>
                    <h3 class="text-white font-semibold mb-4 text-lg">Quick Links</h3>
                    <ul class="space-y-2">
                        <li><a href="index.php?view=projects" class="hover:text-white transition">Current Projects</a></li>
                        <li><a href="index.php?view=benefits" class="hover:text-white transition">Benefits</a></li>
                        <li><a href="index.php?view=about" class="hover:text-white transition">About Us</a></li>
                        <li><a href="index.php?view=research" class="hover:text-white transition">Research</a></li>
                        <li><a href="index.php?view=faq" class="hover:text-white transition">FAQ</a></li>
                        <?php if (!isRespondentLoggedIn()): ?>
                            <li><a href="signup.php" class="hover:text-white transition font-semibold">Register</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div>
                    <h3 class="text-white font-semibold mb-4 text-lg">Research Types</h3>
                    <ul class="space-y-2">
                        <li><a href="index.php?view=research" class="hover:text-white transition">Accompanied shopping</a></li>
                        <li><a href="index.php?view=research" class="hover:text-white transition">In-home interviews</a></li>
                        <li><a href="index.php?view=research" class="hover:text-white transition">Online communities</a></li>
                        <li><a href="index.php?view=research" class="hover:text-white transition">Paid focus groups</a></li>
                        <li><a href="index.php?view=research" class="hover:text-white transition">Remote user research interviews</a></li>
                        <li><a href="index.php?view=research" class="hover:text-white transition">User experience testing</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-white font-semibold mb-4 text-lg">Legal & Privacy</h3>
                    <ul class="space-y-2">
                        <li><a href="#" class="hover:text-white transition">Privacy Policy</a></li>
                        <li><a href="#" class="hover:text-white transition">Data Protection</a></li>
                        <li><a href="#" class="hover:text-white transition">Terms & Conditions</a></li>
                        <li><a href="#" class="hover:text-white transition">GDPR Compliance</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-white font-semibold mb-4 text-lg">Contact Us</h3>
                    <ul class="space-y-3">
                        <li class="flex items-start">
                            <svg class="w-5 h-5 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                            </svg>
                            <a href="mailto:info@sparrowresearchlimited.co.uk" class="hover:text-white transition">info@sparrowresearchlimited.co.uk</a>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-5 h-5 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            <span class="hover:text-white transition">Nottingham &amp; Derby area</span>
                        </li>
                        <li class="mt-4 pt-4 border-t border-gray-700">
                            <p class="text-sm">Website hosted and maintained by <strong class="text-white">DBN Web Design</strong></p>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-700 mt-8 pt-8 text-center">
                <p>&copy; 2010-<?php echo date('Y'); ?> Sparrow Research Limited. All Rights Reserved.</p>
                <p class="text-sm mt-2 text-gray-500">GDPR Compliant | Registered Data Controller</p>
            </div>
        </div>
    </footer>

    <!-- Cookie Consent Banner -->
    <div id="cookieBanner" class="fixed bottom-0 left-0 right-0 bg-gray-900 text-white p-4 shadow-lg z-50 hidden">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="flex-1">
                    <p class="text-sm">We use cookies to enhance your experience and ensure GDPR compliance. By continuing to use this site, you consent to our use of cookies. <a href="#" class="underline hover:text-blue-300">Learn more</a></p>
                </div>
                <div class="flex gap-3">
                    <button onclick="acceptCookies()" class="bg-blue-600 hover:bg-blue-700 px-6 py-2 rounded-lg font-semibold transition">Accept</button>
                    <button onclick="declineCookies()" class="bg-gray-700 hover:bg-gray-600 px-6 py-2 rounded-lg font-semibold transition">Decline</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Mobile menu toggle
        document.getElementById('mobileMenuBtn').addEventListener('click', function() {
            const menu = document.getElementById('mobileMenu');
            menu.classList.toggle('hidden');
        });

        // User menu dropdown toggle
        const userMenuBtn = document.getElementById('userMenuBtn');
        const userMenu = document.getElementById('userMenu');
        
        if (userMenuBtn && userMenu) {
            userMenuBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                userMenu.classList.toggle('show');
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', function(e) {
                if (!userMenuBtn.contains(e.target) && !userMenu.contains(e.target)) {
                    userMenu.classList.remove('show');
                }
            });
        }

        // Cookie consent
        function acceptCookies() {
            localStorage.setItem('cookieConsent', 'accepted');
            document.getElementById('cookieBanner').classList.add('hidden');
        }

        function declineCookies() {
            localStorage.setItem('cookieConsent', 'declined');
            document.getElementById('cookieBanner').classList.add('hidden');
        }

        // Show cookie banner if consent not given
        if (!localStorage.getItem('cookieConsent')) {
            document.getElementById('cookieBanner').classList.remove('hidden');
        }

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>
