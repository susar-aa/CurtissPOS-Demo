<?php
/**
 * Curtiss POS - Website Footer Component
 * Redesigned with Scalloped Cloud Wave, Payment Trust Strip, Let's Talk Inquiry,
 * Policy Links, Floating WhatsApp Button & Sky Blue Kandy Kids Theme
 */

declare(strict_types=1);
?>
    </main>

    <!-- Accepted Payment Methods Trust Strip -->
    <div style="background: #f5fbff; border-top: 1px solid #d8ecf8; padding: 20px 20px;">
        <div style="max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
            <span style="font-size: 12px; font-weight: 800; color: #004b9b; text-transform: uppercase; letter-spacing: 0.06em;">
                Safe &amp; Flexible Payments
            </span>
            <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 10px;">
                <span style="display: inline-flex; align-items: center; gap: 6px; background: #ffffff; border: 1px solid #cde9fb; border-radius: 999px; padding: 6px 14px; font-size: 12px; font-weight: 700; color: #0f2942;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0088cc" stroke-width="2.2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                    Visa / Mastercard
                </span>
                <span style="display: inline-flex; align-items: center; gap: 6px; background: #ffffff; border: 1px solid #cde9fb; border-radius: 999px; padding: 6px 14px; font-size: 12px; font-weight: 700; color: #0f2942;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0088cc" stroke-width="2.2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    KOKO (3x Interest-Free)
                </span>
                <span style="display: inline-flex; align-items: center; gap: 6px; background: #ffffff; border: 1px solid #cde9fb; border-radius: 999px; padding: 6px 14px; font-size: 12px; font-weight: 700; color: #0f2942;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0088cc" stroke-width="2.2"><path d="M3 21h18"></path><path d="M5 21V7l8-4v18"></path><path d="M19 21V11l-6-4"></path></svg>
                    Bank Transfer
                </span>
                <span style="display: inline-flex; align-items: center; gap: 6px; background: #ffffff; border: 1px solid #cde9fb; border-radius: 999px; padding: 6px 14px; font-size: 12px; font-weight: 700; color: #0f2942;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0088cc" stroke-width="2.2"><path d="M12 1v22"></path><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                    Cash on Delivery
                </span>
            </div>
        </div>
    </div>

    <!-- Scalloped Cloud Wave Transition into Footer -->
    <div style="width: 100%; overflow: hidden; line-height: 0; background: #f5fbff;">
        <svg viewBox="0 0 1440 70" preserveAspectRatio="none" style="width: 100%; height: 54px; display: block;">
            <path fill="#3cb5f5" fill-opacity="0.35" d="M0,40 Q60,5 120,40 T240,40 T360,40 T480,40 T600,40 T720,40 T840,40 T960,40 T1080,40 T1200,40 T1320,40 T1440,40 L1440,70 L0,70 Z"></path>
            <path fill="#1ba8f0" d="M0,48 Q60,14 120,48 T240,48 T360,48 T480,48 T600,48 T720,48 T840,48 T960,48 T1080,48 T1200,48 T1320,48 T1440,48 L1440,70 L0,70 Z"></path>
        </svg>
    </div>

    <footer style="background: linear-gradient(180deg, #1ba8f0 0%, #0077cc 100%); color: #ffffff; padding: 36px 20px 18px; position: relative; overflow: hidden;">
        <div style="max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 32px; margin-bottom: 36px; position: relative; z-index: 2;">
            <div>
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 14px;">
                    <img src="../Curtiss-bg-removed.png" loading="lazy" alt="CurtissPOS Logo" style="width: 48px; height: 48px; border-radius: 50%; border: 2px solid #ffffff; background: #ffffff; object-fit: contain;">
                    <div>
                        <div style="font-weight: 800; font-size: 17px; color: #ffffff;">CurtissPOS</div>
                        <div style="font-size: 11px; color: #dff3ff; font-weight: 600;">Computer &amp; Tech Store</div>
                    </div>
                </div>
                <p style="font-size: 12.5px; color: #e6f6ff; line-height: 1.6; margin-bottom: 14px;">
                    Let&rsquo;s Talk — enter your email or phone for baby care updates &amp; seasonal offers.
                </p>
                <form onsubmit="event.preventDefault(); document.getElementById('footerTalkMsg').style.display='block'; this.reset();" style="display: flex; background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.35); border-radius: 999px; padding: 4px 4px 4px 14px; max-width: 270px;">
                    <input type="text" required placeholder="Email or Phone..." style="flex: 1; background: transparent; border: none; outline: none; color: #ffffff; font-size: 12.5px; font-family: inherit;">
                    <button type="submit" aria-label="Submit inquiry" style="width: 30px; height: 30px; border-radius: 50%; border: none; background: #ffffff; color: #004b9b; cursor: pointer; display: flex; align-items: center; justify-content: center; font-weight: 800;">&rarr;</button>
                </form>
                <div id="footerTalkMsg" style="display: none; font-size: 11.5px; color: #dff3ff; font-weight: 700; margin-top: 6px;">Thank you! We&rsquo;ll stay in touch.</div>
            </div>

            <div>
                <h4 style="font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #ffffff; margin-bottom: 14px;">
                    Quick Links
                </h4>
                <ul style="list-style: none; font-size: 13px; line-height: 2;">
                    <li><a href="index.php" style="color: #e6f6ff; text-decoration: none;">Home</a></li>
                    <li><a href="shop.php" style="color: #e6f6ff; text-decoration: none;">Shop Catalog</a></li>
                    <li><a href="cart.php" style="color: #e6f6ff; text-decoration: none;">Cart &amp; Checkout</a></li>
                    <li><a href="track.php" style="color: #e6f6ff; text-decoration: none;">Track Delivery</a></li>
                    <li><a href="profile.php" style="color: #e6f6ff; text-decoration: none;">Customer Account</a></li>
                </ul>
            </div>

            <div>
                <h4 style="font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #ffffff; margin-bottom: 14px;">
                    Policies &amp; Help
                </h4>
                <ul style="list-style: none; font-size: 13px; line-height: 2;">
                    <li><a href="policy.php?type=shipping" style="color: #e6f6ff; text-decoration: none;">Shipping &amp; Delivery Policy</a></li>
                    <li><a href="policy.php?type=returns" style="color: #e6f6ff; text-decoration: none;">Return &amp; Refund Policy</a></li>
                    <li><a href="policy.php?type=privacy" style="color: #e6f6ff; text-decoration: none;">Privacy Policy</a></li>
                    <li><a href="policy.php?type=terms" style="color: #e6f6ff; text-decoration: none;">Terms &amp; Conditions</a></li>
                </ul>
            </div>

            <div>
                <h4 style="font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #ffffff; margin-bottom: 14px;">
                    Branches &amp; Contact
                </h4>
                <ul style="list-style: none; font-size: 12.5px; color: #e6f6ff; line-height: 1.9;">
                    <li><strong>Main Branch:</strong> Kurunegala, Sri Lanka</li>
                    <li><strong>Website:</strong> trycurtiss.com</li>
                    <li><strong>Hotline:</strong> +94 37 222 3344</li>
                    <li><strong>WhatsApp:</strong> +94 77 123 4567</li>
                    <li><strong>Email:</strong> trycurtiss@gmail.com</li>
                </ul>
            </div>
        </div>

        <div style="max-width: 1200px; margin: 0 auto; border-top: 1px solid rgba(255,255,255,0.22); padding-top: 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; font-size: 11.5px; color: #dff3ff; position: relative; z-index: 2;">
            <span>&copy; <?= date('Y') ?> CurtissPOS. All rights reserved.</span>
            <span>Island-Wide Delivery • Secure Phone OTP</span>
        </div>

        <!-- Oversized Brand Watermark matching Image 3 -->
        <div aria-hidden="true" style="max-width: 1240px; margin: 12px auto -18px; text-align: center; font-size: clamp(46px, 10vw, 130px); font-weight: 800; letter-spacing: 0.04em; color: rgba(255, 255, 255, 0.22); line-height: 0.9; user-select: none; pointer-events: none;">
            CURTISSPOS
        </div>
    </footer>

    <!-- Floating WhatsApp Customer Support Button -->
    <a href="https://wa.me/94771234567" target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp" title="Chat on WhatsApp" style="position: fixed; bottom: 22px; right: 22px; z-index: 950; display: inline-flex; align-items: center; gap: 8px; background: #16a34a; color: #ffffff; padding: 11px 16px; border-radius: 999px; font-size: 13px; font-weight: 800; text-decoration: none; box-shadow: 0 10px 24px rgba(22, 163, 74, 0.35);">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
        <span>WhatsApp</span>
    </a>

</body>
</html>
