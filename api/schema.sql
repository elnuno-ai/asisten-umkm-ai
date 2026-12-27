CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    plan ENUM('free', 'premium') NOT NULL DEFAULT 'free',
    role ENUM('member', 'admin') NOT NULL DEFAULT 'member',
    status ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    referral_code VARCHAR(32) NOT NULL,
    referred_by_code VARCHAR(32) NULL,
    email_verified_at TIMESTAMP NULL DEFAULT NULL,
    last_login_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_referral_code (referral_code),
    KEY idx_users_referred_by (referred_by_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    type ENUM('verify_email', 'reset_password') NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_auth_tokens_hash (token_hash),
    KEY idx_auth_tokens_user_type (user_id, type),
    CONSTRAINT fk_auth_tokens_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS business_profiles (
    user_id INT UNSIGNED NOT NULL,
    nama_bisnis VARCHAR(150) NOT NULL DEFAULT '',
    jenis_usaha VARCHAR(150) NOT NULL DEFAULT '',
    lokasi VARCHAR(150) NOT NULL DEFAULT '',
    target_pembeli VARCHAR(255) NOT NULL DEFAULT '',
    produk_utama VARCHAR(255) NOT NULL DEFAULT '',
    harga_jual VARCHAR(100) NOT NULL DEFAULT '',
    keunggulan VARCHAR(255) NOT NULL DEFAULT '',
    channel VARCHAR(150) NOT NULL DEFAULT '',
    tone_komunikasi VARCHAR(100) NOT NULL DEFAULT '',
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_business_profiles_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS diagnosis_results (
    user_id INT UNSIGNED NOT NULL,
    score TINYINT UNSIGNED NOT NULL DEFAULT 0,
    phase TINYINT UNSIGNED NOT NULL DEFAULT 1,
    answers JSON NULL,
    completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_diagnosis_results_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roadmap_progress (
    user_id INT UNSIGNED NOT NULL,
    step_id VARCHAR(64) NOT NULL,
    completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, step_id),
    CONSTRAINT fk_roadmap_progress_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    provider VARCHAR(32) NOT NULL,
    model VARCHAR(100) NOT NULL DEFAULT '',
    prompt MEDIUMTEXT NOT NULL,
    response MEDIUMTEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ai_history_user_created (user_id, created_at),
    CONSTRAINT fk_ai_history_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS affiliate_clicks (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ref_code VARCHAR(32) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_affiliate_clicks_ref (ref_code),
    KEY idx_affiliate_clicks_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activation_codes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(64) NOT NULL,
    label VARCHAR(150) NOT NULL DEFAULT '',
    max_uses INT UNSIGNED NOT NULL DEFAULT 0,
    used_count INT UNSIGNED NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    expires_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_activation_codes_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activation_redemptions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code_id INT UNSIGNED NULL DEFAULT NULL,
    user_id INT UNSIGNED NOT NULL,
    code_used VARCHAR(64) NOT NULL,
    redeemed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_activation_redemptions_user (user_id, redeemed_at),
    KEY idx_activation_redemptions_code (code_id, redeemed_at),
    CONSTRAINT fk_activation_redemptions_code FOREIGN KEY (code_id) REFERENCES activation_codes (id) ON DELETE SET NULL,
    CONSTRAINT fk_activation_redemptions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_posts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(190) NOT NULL,
    type ENUM('artikel', 'event') NOT NULL DEFAULT 'artikel',
    label VARCHAR(80) NOT NULL DEFAULT '',
    title VARCHAR(255) NOT NULL,
    excerpt VARCHAR(500) NOT NULL DEFAULT '',
    body MEDIUMTEXT NOT NULL,
    date_label VARCHAR(100) NOT NULL DEFAULT '',
    read_time VARCHAR(50) NOT NULL DEFAULT '',
    event_date VARCHAR(120) NOT NULL DEFAULT '',
    event_location VARCHAR(150) NOT NULL DEFAULT '',
    icon VARCHAR(100) NOT NULL DEFAULT 'fa-solid fa-newspaper',
    cover_image VARCHAR(500) NOT NULL DEFAULT '',
    status ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    published_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_blog_posts_slug (slug),
    KEY idx_blog_posts_status_published (status, published_at),
    KEY idx_blog_posts_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_leads (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(190) NOT NULL,
    source VARCHAR(100) NOT NULL DEFAULT 'blog_lead_magnet',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_blog_leads_email (email),
    KEY idx_blog_leads_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_ad_slots (
    slot_key VARCHAR(64) NOT NULL,
    label VARCHAR(150) NOT NULL DEFAULT '',
    description VARCHAR(255) NOT NULL DEFAULT '',
    image_url VARCHAR(500) NOT NULL DEFAULT '',
    link_url VARCHAR(500) NOT NULL DEFAULT '',
    html_code MEDIUMTEXT NULL,
    enabled TINYINT(1) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (slot_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS affiliate_payouts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    affiliate_user_id INT UNSIGNED NOT NULL,
    referred_user_id INT UNSIGNED NOT NULL,
    amount INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('unpaid', 'paid') NOT NULL DEFAULT 'unpaid',
    note VARCHAR(255) NOT NULL DEFAULT '',
    paid_at DATETIME NULL DEFAULT NULL,
    created_by INT UNSIGNED NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_affiliate_payouts_referred (referred_user_id),
    KEY idx_affiliate_payouts_affiliate (affiliate_user_id, status),
    KEY idx_affiliate_payouts_status (status, paid_at),
    CONSTRAINT fk_affiliate_payouts_affiliate FOREIGN KEY (affiliate_user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_affiliate_payouts_referred FOREIGN KEY (referred_user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_affiliate_payouts_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_audit_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id INT UNSIGNED NULL DEFAULT NULL,
    action VARCHAR(64) NOT NULL,
    target_type VARCHAR(32) NULL DEFAULT NULL,
    target_id VARCHAR(64) NULL DEFAULT NULL,
    meta JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_admin_audit_admin_created (admin_id, created_at),
    KEY idx_admin_audit_action_created (action, created_at),
    CONSTRAINT fk_admin_audit_admin FOREIGN KEY (admin_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_api_keys (
    user_id INT UNSIGNED NOT NULL,
    provider VARCHAR(32) NOT NULL,
    key_encrypted MEDIUMTEXT NOT NULL,
    key_last4 VARCHAR(8) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, provider),
    CONSTRAINT fk_user_api_keys_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_cache (
    cache_key VARCHAR(64) NOT NULL,
    payload MEDIUMTEXT NOT NULL,
    expires_at DATETIME NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (cache_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_transactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    provider VARCHAR(32) NOT NULL DEFAULT 'wijayapay',
    ref_id VARCHAR(100) NOT NULL,
    method_code VARCHAR(64) NOT NULL DEFAULT '',
    method_name VARCHAR(120) NOT NULL DEFAULT '',
    amount INT UNSIGNED NOT NULL DEFAULT 0,
    total_bayar INT UNSIGNED NOT NULL DEFAULT 0,
    total_fee INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('pending', 'paid', 'expired', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
    trx_reference VARCHAR(120) NOT NULL DEFAULT '',
    payment_payload JSON NULL,
    expires_at DATETIME NULL DEFAULT NULL,
    paid_at DATETIME NULL DEFAULT NULL,
    last_checked_at DATETIME NULL DEFAULT NULL,
    raw_response JSON NULL,
    raw_webhook JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payment_transactions_ref (ref_id),
    KEY idx_payment_transactions_user (user_id, created_at),
    KEY idx_payment_transactions_status (status, created_at),
    CONSTRAINT fk_payment_transactions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
