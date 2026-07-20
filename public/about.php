<?php
$pageTitle = 'About Us';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding: var(--spacing-3xl) var(--spacing-md);">
    <div class="row">
        <div class="col-12">
            <h1 style="margin-bottom: var(--spacing-xl);">About Climate-Smart Agriculture</h1>
            
            <div class="card" style="margin-bottom: var(--spacing-xl);">
                <div class="card-body">
                    <h2 style="margin-bottom: var(--spacing-md);">Our Mission</h2>
                    <p style="font-size: var(--font-size-lg); line-height: 1.8;">
                        The Climate-Smart Agriculture Advisory System is a digital platform designed to help smallholder farmers make better farming decisions in the face of climate change. We transform complex climate and agricultural data into simple, actionable guidance that farmers can understand and act upon.
                    </p>
                </div>
            </div>
            
            <div class="card" style="margin-bottom: var(--spacing-xl);">
                <div class="card-body">
                    <h2 style="margin-bottom: var(--spacing-md);">The Problem We Solve</h2>
                    <p style="margin-bottom: var(--spacing-md);">
                        Climate change has destroyed the predictability that farmers once relied on. Today, farmers face:
                    </p>
                    <ul style="margin-left: var(--spacing-xl); line-height: 2;">
                        <li>Unpredictable rainfall that comes too early, too late, too heavy, or not at all</li>
                        <li>Extreme temperatures that destroy crops during sensitive growth stages</li>
                        <li>New pests and diseases that thrive in warmer conditions</li>
                        <li>Wasted resources from over-watering or over-fertilizing</li>
                        <li>Economic vulnerability where one bad season can push a family into poverty</li>
                        <li>Information isolation where farmers lack access to scientific data</li>
                    </ul>
                </div>
            </div>
            
            <div class="card" style="margin-bottom: var(--spacing-xl);">
                <div class="card-body">
                    <h2 style="margin-bottom: var(--spacing-md);">Our Solution</h2>
                    <p style="margin-bottom: var(--spacing-md);">
                        Our system provides:
                    </p>
                    <div class="row">
                        <div class="col-6">
                            <h4 style="margin-bottom: var(--spacing-sm);">🌤️ Hyper-Local Weather Data</h4>
                            <p class="text-muted">
                                Real-time weather information specific to your farm's exact GPS location.
                            </p>
                        </div>
                        <div class="col-6">
                            <h4 style="margin-bottom: var(--spacing-sm);">🌾 Crop-Specific Advice</h4>
                            <p class="text-muted">
                                Recommendations tailored to your crop type, variety, and growth stage.
                            </p>
                        </div>
                        <div class="col-6">
                            <h4 style="margin-bottom: var(--spacing-sm);">💧 Irrigation Guidance</h4>
                            <p class="text-muted">
                                Know exactly when and how much to water based on forecasts.
                            </p>
                        </div>
                        <div class="col-6">
                            <h4 style="margin-bottom: var(--spacing-sm);">🐛 Pest & Disease Warnings</h4>
                            <p class="text-muted">
                                Early alerts based on weather conditions that favor outbreaks.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card" style="margin-bottom: var(--spacing-xl);">
                <div class="card-body">
                    <h2 style="margin-bottom: var(--spacing-md);">Our Impact</h2>
                    <div class="row text-center">
                        <div class="col-4">
                            <div style="font-size: var(--font-size-3xl); font-weight: 600; color: var(--color-primary);">30%</div>
                            <p class="text-muted">Average Yield Increase</p>
                        </div>
                        <div class="col-4">
                            <div style="font-size: var(--font-size-3xl); font-weight: 600; color: var(--color-primary);">40%</div>
                            <p class="text-muted">Water Savings</p>
                        </div>
                        <div class="col-4">
                            <div style="font-size: var(--font-size-3xl); font-weight: 600; color: var(--color-primary);">25%</div>
                            <p class="text-muted">Cost Reduction</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card" style="margin-bottom: var(--spacing-xl);">
                <div class="card-body">
                    <h2 style="margin-bottom: var(--spacing-md);">Our Partners</h2>
                    <p class="text-muted">
                        We work with agricultural research institutions, government agencies, NGOs, and local farmer cooperatives to ensure our recommendations are scientifically accurate and locally relevant.
                    </p>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <h2 style="margin-bottom: var(--spacing-md);">Contact Us</h2>
                    <p class="text-muted">
                        Have questions? We'd love to hear from you.
                    </p>
                    <p>
                        <strong>Email:</strong> support@climatesmart.local<br>
                        <strong>Phone:</strong> +254 700 000 000<br>
                        <strong>Address:</strong> Nairobi, Kenya
                    </p>
                    <?php if (!$isLoggedIn): ?>
                        <div style="margin-top: var(--spacing-lg);">
                            <a href="<?php echo APP_URL; ?>/public/register.php" class="btn btn-primary">
                                Join Us Today
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
