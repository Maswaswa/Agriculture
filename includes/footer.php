    </main>
    
    <!-- Footer -->
    <footer class="bg-light" style="margin-top: auto; padding: 2rem 0; border-top: 1px solid var(--color-gray-200);">
        <div class="container">
            <div class="row">
                <div class="col-4">
                    <h5>About Us</h5>
                    <p class="text-muted" style="font-size: var(--font-size-sm);">
                        Empowering smallholder farmers with personalized, weather-based agricultural recommendations to protect livelihoods from climate uncertainty.
                    </p>
                </div>
                <div class="col-4">
                    <h5>Quick Links</h5>
                    <ul style="list-style: none; padding: 0;">
                        <li><a href="<?php echo APP_URL; ?>/public/about.php" style="font-size: var(--font-size-sm);">About</a></li>
                        <li><a href="<?php echo APP_URL; ?>/public/community.php" style="font-size: var(--font-size-sm);">Community</a></li>
                        <li><a href="<?php echo APP_URL; ?>/public/knowledge.php" style="font-size: var(--font-size-sm);">Knowledge Base</a></li>
                        <?php if (!$isLoggedIn): ?>
                            <li><a href="<?php echo APP_URL; ?>/public/register.php" style="font-size: var(--font-size-sm);">Register</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="col-4">
                    <h5>Contact</h5>
                    <p class="text-muted" style="font-size: var(--font-size-sm);">
                        Email: support@climatesmart.local<br>
                        Phone: +254 700 000 000
                    </p>
                </div>
            </div>
            <hr style="margin: var(--spacing-lg) 0; border: none; border-top: 1px solid var(--color-gray-300);">
            <div class="text-center text-muted" style="font-size: var(--font-size-sm);">
                &copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.
            </div>
        </div>
    </footer>
    
    <!-- JavaScript -->
    <script src="<?php echo ASSETS_URL; ?>/js/main.js"></script>
</body>
</html>
