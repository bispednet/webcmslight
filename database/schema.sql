-- Bisped custom CMS schema
SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    display_name VARCHAR(100) NOT NULL,
    wallet_address CHAR(42) NOT NULL UNIQUE,
    email VARCHAR(150) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_sessions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    session_token CHAR(64) NOT NULL UNIQUE,
    user_agent VARCHAR(255) NULL,
    ip_address VARBINARY(16) NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_nonces (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nonce CHAR(64) NOT NULL UNIQUE,
    admin_id INT UNSIGNED NULL,
    expires_at DATETIME NOT NULL,
    consumed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NULL UNIQUE,
    display_name VARCHAR(190) NULL,
    avatar_url VARCHAR(500) NULL,
    status ENUM('active','disabled') NOT NULL DEFAULT 'active',
    password_hash VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_identities (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    provider ENUM('google','password','evm_wallet','solana_wallet') NOT NULL,
    provider_subject VARCHAR(255) NOT NULL,
    provider_email VARCHAR(190) NULL,
    metadata_json JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_provider_subject (provider, provider_subject),
    INDEX idx_user_identities_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_wallets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    chain ENUM('evm','solana') NOT NULL,
    address VARCHAR(120) NOT NULL,
    label VARCHAR(120) NULL,
    is_admin_allowed TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_chain_address (chain, address),
    INDEX idx_user_wallets_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_roles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    role_key ENUM('admin','commesso','cliente') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_role (user_id, role_key),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_nonces (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider ENUM('evm_wallet','solana_wallet') NOT NULL,
    address VARCHAR(120) NOT NULL,
    nonce CHAR(64) NOT NULL UNIQUE,
    message TEXT NOT NULL,
    expires_at DATETIME NOT NULL,
    consumed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_auth_nonce_lookup (provider, address, nonce)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_audit_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    provider VARCHAR(40) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    result ENUM('success','failure') NOT NULL,
    reason VARCHAR(255) NULL,
    ip_address VARBINARY(16) NULL,
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_auth_audit_user (user_id),
    INDEX idx_auth_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_address VARCHAR(64) NOT NULL,
    model VARCHAR(40) NOT NULL,
    field_key VARCHAR(80) NOT NULL,
    id_ref VARCHAR(150) NULL,
    old_value TEXT NULL,
    new_value TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    archived_at DATETIME NULL,
    category_slug VARCHAR(80) NULL,
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(150) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    image_url VARCHAR(500) NULL,
    icon_key VARCHAR(50) NOT NULL,
    external_link VARCHAR(255) NULL,
    hero_title VARCHAR(200) NULL,
    hero_subtitle TEXT NULL,
    cta_text VARCHAR(100) NULL,
    cta_link VARCHAR(255) NULL,
    category VARCHAR(120) NULL,
    subcategory VARCHAR(80) NULL,
    subcategory_label VARCHAR(120) NULL,
    tags VARCHAR(255) NULL,
    sku VARCHAR(120) NULL,
    price DECIMAL(10,2) NULL,
    sale_price DECIMAL(10,2) NULL,
    campaign_label VARCHAR(120) NULL,
    stock_status VARCHAR(80) NULL,
    stock_qty INT UNSIGNED DEFAULT 0,
    supplier_key VARCHAR(32) NULL,
    supplier_cost DECIMAL(12,4) NULL,
    supplier_status VARCHAR(32) NOT NULL DEFAULT 'unverified',
    supplier_seen_at DATETIME NULL,
    supplier_stock_checked_at DATETIME NULL,
    supplier_price_checked_at DATETIME NULL,
    min_sell_price DECIMAL(12,2) NULL,
    catalog_block_reason VARCHAR(80) NULL,
    content_html LONGTEXT NULL,
    featured_order INT UNSIGNED DEFAULT 0,
    is_payment_product TINYINT(1) NOT NULL DEFAULT 0,
    payment_method ENUM('none','paypal','crypto') NOT NULL DEFAULT 'none',
    delivery_method ENUM('shipping','pickup','both') NOT NULL DEFAULT 'pickup',
    paypal_pay_later_enabled TINYINT(1) NOT NULL DEFAULT 0,
    payment_notes VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_features (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    feature_text VARCHAR(255) NOT NULL,
    sort_order INT UNSIGNED DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_metrics (
    product_id INT UNSIGNED PRIMARY KEY,
    views_total BIGINT UNSIGNED NOT NULL DEFAULT 0,
    views_30d BIGINT UNSIGNED NOT NULL DEFAULT 0,
    last_viewed_at TIMESTAMP NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_metric_daily (
    product_id INT UNSIGNED NOT NULL,
    metric_date DATE NOT NULL,
    views INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (product_id, metric_date),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_payment_orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    public_id CHAR(32) NOT NULL UNIQUE,
    product_id INT UNSIGNED NULL,
    product_id_snapshot INT UNSIGNED NULL,
    product_sku VARCHAR(120) NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    request_key CHAR(64) NULL,
    stock_reserved TINYINT(1) NOT NULL DEFAULT 0,
    product_name VARCHAR(190) NOT NULL,
    product_slug VARCHAR(150) NOT NULL,
    payment_method ENUM('paypal','crypto') NOT NULL,
    delivery_method ENUM('shipping','pickup') NOT NULL DEFAULT 'pickup',
    status ENUM('created','approved','completed','cancelled','failed','pending_crypto','capturing','reconcile') NOT NULL DEFAULT 'created',
    currency CHAR(3) NOT NULL DEFAULT 'EUR',
    amount DECIMAL(10,2) NOT NULL,
    paypal_order_id VARCHAR(64) NULL UNIQUE,
    paypal_capture_id VARCHAR(120) NULL,
    payer_email VARCHAR(190) NULL,
    payer_name VARCHAR(190) NULL,
    raw_response_json JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_current_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    UNIQUE KEY uq_orders_request_key (request_key),
    INDEX idx_orders_reservations (product_id,stock_reserved),
    INDEX idx_product_payment_orders_product (product_id),
    INDEX idx_product_payment_orders_status (status),
    INDEX idx_product_payment_orders_paypal_order (paypal_order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pc_component_specs (
    product_id INT UNSIGNED PRIMARY KEY,
    component_type VARCHAR(40) NOT NULL,
    platform_brand VARCHAR(40) NULL,
    socket VARCHAR(40) NULL,
    chipset VARCHAR(40) NULL,
    memory_type VARCHAR(20) NULL,
    form_factor VARCHAR(40) NULL,
    wattage INT UNSIGNED NULL,
    capacity_gb INT UNSIGNED NULL,
    interface_type VARCHAR(60) NULL,
    metadata_json JSON NULL,
    confidence TINYINT UNSIGNED NOT NULL DEFAULT 40,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_pc_specs_type (component_type),
    INDEX idx_pc_specs_socket (socket),
    INDEX idx_pc_specs_memory (memory_type),
    INDEX idx_pc_specs_platform (platform_brand)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pc_builds (
    product_id INT UNSIGNED PRIMARY KEY,
    profile_key VARCHAR(80) NOT NULL,
    budget_ceiling DECIMAL(10,2) NULL,
    target_use VARCHAR(120) NOT NULL DEFAULT 'gaming',
    base_platform VARCHAR(40) NULL,
    generation_hint VARCHAR(120) NULL,
    metadata_json JSON NULL,
    last_generated_at DATETIME NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_pc_builds_profile (profile_key),
    INDEX idx_pc_builds_budget (budget_ceiling)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pc_build_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    build_product_id INT UNSIGNED NOT NULL,
    component_product_id INT UNSIGNED NOT NULL,
    component_type VARCHAR(40) NOT NULL,
    qty INT UNSIGNED NOT NULL DEFAULT 1,
    is_required TINYINT(1) NOT NULL DEFAULT 1,
    is_user_configurable TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (build_product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (component_product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_pc_build_item (build_product_id, component_type, component_product_id),
    INDEX idx_pc_build_items_build (build_product_id, sort_order),
    INDEX idx_pc_build_items_component (component_product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pc_commercial_policies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    source VARCHAR(40) NOT NULL DEFAULT 'fallback',
    policy_json JSON NOT NULL,
    notes TEXT NULL,
    generated_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pc_policies_generated (generated_at),
    INDEX idx_pc_policies_source (source)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS agents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    chain VARCHAR(80) NOT NULL,
    status ENUM('Live','In Development') NOT NULL DEFAULT 'Live',
    summary TEXT NOT NULL,
    site_url VARCHAR(255) NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    badge VARCHAR(120) NULL,
    featured_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS partners (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    logo_url VARCHAR(255) NOT NULL,
    badge_logo_url VARCHAR(255) NULL,
    url VARCHAR(255) NOT NULL,
    summary TEXT NOT NULL,
    status ENUM('Active','In Discussion') NOT NULL,
    featured_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS team_members (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    role VARCHAR(150) NOT NULL,
    bio TEXT NOT NULL,
    avatar_url VARCHAR(255) NOT NULL,
    telegram_url VARCHAR(255) NULL,
    x_url VARCHAR(255) NULL,
    sort_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roadmap_phases (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    phase_label VARCHAR(180) NOT NULL,
    phase_key VARCHAR(64) NOT NULL UNIQUE,
    timeline VARCHAR(120) NOT NULL,
    goal TEXT NOT NULL,
    sort_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roadmap_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    roadmap_phase_id INT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    sort_order INT UNSIGNED DEFAULT 0,
    FOREIGN KEY (roadmap_phase_id) REFERENCES roadmap_phases(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS always_on_tracks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    sort_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commands (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    command VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    sort_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS case_studies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client VARCHAR(150) NOT NULL,
    chain VARCHAR(80) NOT NULL,
    title VARCHAR(200) NOT NULL,
    summary TEXT NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    sort_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS press_assets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    asset_type ENUM('Logo','Brand Guide','One-Pager') NOT NULL,
    label VARCHAR(150) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    sort_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transparency_wallets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(150) NOT NULL,
    wallet_address VARCHAR(120) NOT NULL,
    sort_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transparency_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(200) NOT NULL,
    report_url VARCHAR(255) NOT NULL,
    sort_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS legal_sections (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content_html LONGTEXT NOT NULL,
    sort_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS navigation_groups (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    menu_key ENUM('header','footer') NOT NULL,
    group_key VARCHAR(60) NOT NULL UNIQUE,
    title VARCHAR(120) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS navigation_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    group_id INT UNSIGNED NOT NULL,
    label VARCHAR(150) NOT NULL,
    url VARCHAR(255) NOT NULL,
    icon_key VARCHAR(80) NULL,
    is_external TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id) REFERENCES navigation_groups(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS social_proof_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    content_type ENUM('Tweet','Testimonial','Media') NOT NULL,
    author_name VARCHAR(150) NOT NULL,
    author_handle VARCHAR(150) NOT NULL,
    author_avatar_url VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    link VARCHAR(255) NOT NULL,
    sort_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS faq_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question VARCHAR(255) NOT NULL,
    answer TEXT NOT NULL,
    sort_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(150) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    title_en VARCHAR(200) NOT NULL DEFAULT '',
    published_at DATE NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    snippet TEXT NOT NULL,
    snippet_en TEXT NULL,
    content_html LONGTEXT NOT NULL,
    content_html_en LONGTEXT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    related_product_tags VARCHAR(255) NULL,
    source_url VARCHAR(500) NULL,
    source_fingerprint CHAR(64) NULL,
    auto_generated TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_blog_source_url (source_url(191)),
    INDEX idx_blog_source_fingerprint (source_fingerprint)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    ip_address VARBINARY(16) NULL,
    user_agent VARCHAR(255) NULL,
    sector VARCHAR(24) NULL,
    status ENUM('new','read','archived') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointment_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(80) NULL,
    service_type VARCHAR(120) NOT NULL,
    meeting_type ENUM('negozio','meet','whatsapp') NOT NULL DEFAULT 'negozio',
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    notes TEXT NULL,
    status ENUM('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
    google_event_id VARCHAR(190) NULL,
    meet_url VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_appointment_status_start (status, starts_at),
    INDEX idx_appointment_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_conversations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    public_id CHAR(36) NOT NULL UNIQUE,
    session_id VARCHAR(128) NOT NULL,
    channel ENUM('site_widget','admin_test') NOT NULL DEFAULT 'site_widget',
    locale ENUM('it','en') NOT NULL DEFAULT 'it',
    status ENUM('open','qualified','handed_to_whatsapp','appointment_requested','closed','spam','error') NOT NULL DEFAULT 'open',
    entry_context VARCHAR(120) NULL,
    entry_url VARCHAR(500) NULL,
    customer_name VARCHAR(150) NULL,
    customer_phone VARCHAR(80) NULL,
    customer_email VARCHAR(190) NULL,
    customer_type ENUM('privato','business','non_definito') NOT NULL DEFAULT 'non_definito',
    main_sector VARCHAR(80) NULL,
    urgency ENUM('bassa','media','alta','immediata') NULL,
    lead_score TINYINT UNSIGNED NOT NULL DEFAULT 0,
    current_step VARCHAR(80) NOT NULL DEFAULT 'opening',
    structured_data JSON NULL,
    summary TEXT NULL,
    privacy_decided_at DATETIME NULL,
    consent_privacy TINYINT(1) NOT NULL DEFAULT 0,
    ip_address VARBINARY(16) NULL,
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_ai_conv_session (session_id),
    INDEX idx_ai_conv_status (status),
    INDEX idx_ai_conv_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id BIGINT UNSIGNED NOT NULL,
    role ENUM('assistant','user','handoff') NOT NULL,
    content LONGTEXT NOT NULL,
    content_json JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES ai_conversations(id) ON DELETE CASCADE,
    INDEX idx_ai_msg_conversation (conversation_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_leads (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id BIGINT UNSIGNED NOT NULL UNIQUE,
    status ENUM('new','qualified','contacted','quoted','won','lost','archived') NOT NULL DEFAULT 'new',
    name VARCHAR(150) NULL,
    phone VARCHAR(80) NULL,
    email VARCHAR(190) NULL,
    customer_type ENUM('privato','business','non_definito') NOT NULL DEFAULT 'non_definito',
    sector VARCHAR(80) NOT NULL,
    need_summary TEXT NOT NULL,
    urgency ENUM('bassa','media','alta','immediata') NULL,
    lead_score TINYINT UNSIGNED NOT NULL DEFAULT 0,
    assigned_to VARCHAR(120) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES ai_conversations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_quotes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id BIGINT UNSIGNED NOT NULL,
    lead_id BIGINT UNSIGNED NULL,
    quote_level ENUM('base','smart','premium') NOT NULL,
    title VARCHAR(190) NOT NULL,
    summary TEXT NOT NULL,
    items_json JSON NOT NULL,
    special_condition TEXT NULL,
    disclaimers TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES ai_conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (lead_id) REFERENCES ai_leads(id) ON DELETE SET NULL,
    INDEX idx_ai_quotes_conversation (conversation_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_knowledge_sources (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    source_type ENUM('page','product','blog_post','faq','service','manual') NOT NULL,
    source_ref VARCHAR(190) NOT NULL,
    title VARCHAR(255) NOT NULL,
    content_hash CHAR(64) NOT NULL,
    locale ENUM('it','en') NOT NULL DEFAULT 'it',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_ai_knowledge_source (source_type, source_ref, locale)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_knowledge_chunks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    source_id BIGINT UNSIGNED NOT NULL,
    chunk_index INT UNSIGNED NOT NULL DEFAULT 0,
    content TEXT NOT NULL,
    keywords VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (source_id) REFERENCES ai_knowledge_sources(id) ON DELETE CASCADE,
    FULLTEXT KEY ft_ai_chunk_content (content)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_special_conditions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    condition_key VARCHAR(80) NOT NULL UNIQUE,
    title VARCHAR(190) NOT NULL,
    description TEXT NOT NULL,
    sector VARCHAR(80) NULL,
    min_lead_score TINYINT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS catalog_sync_runs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    supplier_key VARCHAR(32) NOT NULL,
    mode VARCHAR(32) NOT NULL,
    status VARCHAR(20) NOT NULL,
    started_at DATETIME NOT NULL,
    completed_at DATETIME NULL,
    input_count INT UNSIGNED NOT NULL DEFAULT 0,
    stats_json JSON NULL,
    error_message VARCHAR(500) NULL,
    INDEX idx_catalog_sync_supplier (supplier_key, started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS web_submissions (
    request_key CHAR(64) CHARACTER SET ascii PRIMARY KEY,
    reference CHAR(16) CHARACTER SET ascii NOT NULL UNIQUE,
    kind VARCHAR(32) NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    locale CHAR(2) NOT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY idx_submission_entity (kind, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_outbox (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_type VARCHAR(48) NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    target VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT '',
    status VARCHAR(16) NOT NULL DEFAULT 'pending',
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    available_at DATETIME NOT NULL,
    started_at DATETIME NULL,
    sent_at DATETIME NULL,
    last_error VARCHAR(120) NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY idx_contact_job (job_type, entity_id, target),
    INDEX idx_contact_queue (status, available_at, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) CHARACTER SET ascii NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    locale CHAR(2) NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'pending',
    generation CHAR(32) CHARACTER SET ascii NOT NULL UNIQUE,
    requested_at DATETIME NOT NULL,
    confirmed_at DATETIME NULL,
    revoked_at DATETIME NULL,
    INDEX idx_subscriber_status (status, confirmed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS newsletter_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subscriber_id BIGINT UNSIGNED NOT NULL,
    generation CHAR(32) CHARACTER SET ascii NOT NULL,
    event_type VARCHAR(20) NOT NULL,
    policy_version VARCHAR(32) NOT NULL,
    locale CHAR(2) NOT NULL,
    occurred_at DATETIME NOT NULL,
    UNIQUE KEY idx_consent_event (subscriber_id, generation, event_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pc_quote_snapshots (
        reference CHAR(32) PRIMARY KEY,
        product_slug VARCHAR(150) NOT NULL,
        selection_json JSON NOT NULL,
        summary TEXT NOT NULL,
        total DECIMAL(12,2) NOT NULL,
        created_at DATETIME NOT NULL,
        expires_at DATETIME NOT NULL,
        INDEX idx_pc_quote_expires (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ingest_log (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        source_id INT UNSIGNED DEFAULT NULL,
        action ENUM('product_upsert','blog_post_created','blog_post_updated','error','info') NOT NULL,
        entity_type VARCHAR(50), entity_slug VARCHAR(150), message TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_created (created_at), KEY idx_source(source_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS ingest_sources (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        brand VARCHAR(80) NOT NULL,
        category ENUM('smartphone','informatica','gaming','connettivita','energia','audio','wearable','tablet','accessori') NOT NULL,
        source_type ENUM('rss','api','sitemap','manual') NOT NULL DEFAULT 'rss',
        url VARCHAR(500) NOT NULL, last_fetched_at TIMESTAMP NULL,
        enabled TINYINT(1) NOT NULL DEFAULT 1, notes VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS editorial_runs (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        source VARCHAR(60) NOT NULL, item_limit SMALLINT UNSIGNED NOT NULL,
        state ENUM('queued','running','drafts','empty','partial','error') NOT NULL DEFAULT 'queued',
        drafts INT UNSIGNED NOT NULL DEFAULT 0, errors INT UNSIGNED NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL, started_at DATETIME NULL, finished_at DATETIME NULL,
        INDEX idx_editorial_state (state,created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commercial_cases (
        source ENUM('contact','appointment','chat') NOT NULL,
        source_id BIGINT UNSIGNED NOT NULL,
        parent_ref VARCHAR(40) NULL,
        sector VARCHAR(50) NOT NULL,
        owner VARCHAR(100) NOT NULL DEFAULT '',
        priority TINYINT UNSIGNED NOT NULL DEFAULT 2,
        stage ENUM('new','qualified','contacted','quoted','won','lost','archived') NOT NULL DEFAULT 'new',
        next_action VARCHAR(255) NOT NULL DEFAULT '',
        due_at DATETIME NULL,
        responded_at DATETIME NULL,
        minutes_spent INT UNSIGNED NOT NULL DEFAULT 0,
        margin DECIMAL(12,2) NULL,
        updated_by BIGINT UNSIGNED NOT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(source,source_id), INDEX idx_cases_followup(stage,due_at), INDEX idx_cases_parent(parent_ref)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS knowledge_reviews (
        source_id BIGINT UNSIGNED PRIMARY KEY,
        origin ENUM('manual','social','offer') NOT NULL,
        sector VARCHAR(50) NOT NULL, url VARCHAR(500) NOT NULL,
        valid_from DATETIME NULL, valid_until DATETIME NULL,
        state ENUM('draft','approved','withdrawn') NOT NULL DEFAULT 'draft',
        reviewed_by BIGINT UNSIGNED NULL, reviewed_at DATETIME NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_knowledge_review FOREIGN KEY(source_id) REFERENCES ai_knowledge_sources(id) ON DELETE CASCADE,
        INDEX idx_review_active(state,valid_until)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS schema_migrations (
        version VARCHAR(160) PRIMARY KEY,
        checksum CHAR(64) NOT NULL,
        applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
