CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(100) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `role_name` VARCHAR(50) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `organizations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(150) NOT NULL,
    `industry` VARCHAR(120) DEFAULT NULL,
    `country` VARCHAR(80) DEFAULT NULL,
    `currency` VARCHAR(10) NOT NULL DEFAULT 'USD',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `analysis_cases` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `organization_id` BIGINT UNSIGNED NOT NULL,
    `mode` VARCHAR(30) NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `objective` TEXT DEFAULT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'draft',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_analysis_cases_organization_id` (`organization_id`),
    CONSTRAINT `fk_analysis_case_organization`
        FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `account_catalog` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(30) NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `account_type` VARCHAR(30) NOT NULL,
    `statement_section` VARCHAR(30) NOT NULL,
    `allows_posting` TINYINT(1) NOT NULL DEFAULT 1,
    `status` VARCHAR(30) NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_account_catalog_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reporting_periods` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `analysis_case_id` BIGINT UNSIGNED NOT NULL,
    `period_label` VARCHAR(60) NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `period_type` VARCHAR(20) NOT NULL,
    `is_historical` TINYINT(1) NOT NULL DEFAULT 1,
    `status` VARCHAR(20) NOT NULL DEFAULT 'open',
    `closed_by` VARCHAR(100) DEFAULT NULL,
    `closed_at` TIMESTAMP NULL DEFAULT NULL,
    `reopened_by` VARCHAR(100) DEFAULT NULL,
    `reopened_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_reporting_periods_analysis_case_id` (`analysis_case_id`),
    CONSTRAINT `fk_reporting_period_case`
        FOREIGN KEY (`analysis_case_id`) REFERENCES `analysis_cases` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `journal_entries` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `analysis_case_id` BIGINT UNSIGNED NOT NULL,
    `entry_type` VARCHAR(30) NOT NULL DEFAULT 'journal',
    `status` VARCHAR(30) NOT NULL DEFAULT 'draft',
    `document_number` VARCHAR(100) DEFAULT NULL,
    `reference` VARCHAR(100) DEFAULT NULL,
    `description` VARCHAR(255) NOT NULL,
    `document_date` DATE NOT NULL,
    `posting_date` DATE NOT NULL,
    `currency` VARCHAR(10) NOT NULL DEFAULT 'USD',
    `total_debit` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `total_credit` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `created_by` VARCHAR(100) NOT NULL,
    `approved_by` VARCHAR(100) DEFAULT NULL,
    `posted_by` VARCHAR(100) DEFAULT NULL,
    `cancelled_by` VARCHAR(100) DEFAULT NULL,
    `reversed_by` VARCHAR(100) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `approved_at` TIMESTAMP NULL DEFAULT NULL,
    `posted_at` TIMESTAMP NULL DEFAULT NULL,
    `cancelled_at` TIMESTAMP NULL DEFAULT NULL,
    `reversed_at` TIMESTAMP NULL DEFAULT NULL,
    `cancel_reason` VARCHAR(255) DEFAULT NULL,
    `reversal_reason` VARCHAR(255) DEFAULT NULL,
    `reversal_of_entry_id` BIGINT UNSIGNED DEFAULT NULL,
    `reversal_entry_id` BIGINT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_journal_entries_analysis_case_id` (`analysis_case_id`),
    CONSTRAINT `fk_journal_entry_case`
        FOREIGN KEY (`analysis_case_id`) REFERENCES `analysis_cases` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `journal_entry_lines` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `journal_entry_id` BIGINT UNSIGNED NOT NULL,
    `normalized_account_code` VARCHAR(30) NOT NULL,
    `normalized_account_name` VARCHAR(150) DEFAULT NULL,
    `debit_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `credit_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `notes` TEXT DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_journal_entry_lines_journal_entry_id` (`journal_entry_id`),
    CONSTRAINT `fk_journal_entry_line_entry`
        FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `movements` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `analysis_case_id` BIGINT UNSIGNED NOT NULL,
    `movement_type` VARCHAR(50) NOT NULL,
    `movement_status` VARCHAR(30) NOT NULL DEFAULT 'draft',
    `document_number` VARCHAR(100) NOT NULL,
    `document_date` DATE NOT NULL,
    `posting_date` DATE NOT NULL,
    `currency` VARCHAR(10) NOT NULL DEFAULT 'USD',
    `counterparty_name` VARCHAR(150) DEFAULT NULL,
    `source_type` VARCHAR(30) NOT NULL DEFAULT 'manual',
    `created_by` VARCHAR(100) NOT NULL,
    `approved_by` VARCHAR(100) DEFAULT NULL,
    `posted_by` VARCHAR(100) DEFAULT NULL,
    `cancelled_by` VARCHAR(100) DEFAULT NULL,
    `reversed_by` VARCHAR(100) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `approved_at` TIMESTAMP NULL DEFAULT NULL,
    `posted_at` TIMESTAMP NULL DEFAULT NULL,
    `cancelled_at` TIMESTAMP NULL DEFAULT NULL,
    `reversed_at` TIMESTAMP NULL DEFAULT NULL,
    `cancel_reason` VARCHAR(255) DEFAULT NULL,
    `reversal_reason` VARCHAR(255) DEFAULT NULL,
    `reversal_of_movement_id` BIGINT UNSIGNED DEFAULT NULL,
    `reversal_movement_id` BIGINT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_movements_analysis_case_id` (`analysis_case_id`),
    CONSTRAINT `fk_movement_case`
        FOREIGN KEY (`analysis_case_id`) REFERENCES `analysis_cases` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `movement_lines` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `movement_id` BIGINT UNSIGNED NOT NULL,
    `normalized_account_code` VARCHAR(30) NOT NULL,
    `normalized_account_name` VARCHAR(150) DEFAULT NULL,
    `debit_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `credit_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `notes` TEXT DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_movement_lines_movement_id` (`movement_id`),
    CONSTRAINT `fk_movement_line_movement`
        FOREIGN KEY (`movement_id`) REFERENCES `movements` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `analysis_case_profiles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `analysis_case_id` BIGINT UNSIGNED NOT NULL,
    `reporting_standard` VARCHAR(80) DEFAULT NULL,
    `scenario_owner` VARCHAR(120) DEFAULT NULL,
    `scenario_version` VARCHAR(60) DEFAULT NULL,
    `horizon_months` INT DEFAULT NULL,
    `benchmark_reference` VARCHAR(180) DEFAULT NULL,
    `scope_notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_analysis_case_profiles_case_id` (`analysis_case_id`),
    CONSTRAINT `fk_analysis_case_profile_case`
        FOREIGN KEY (`analysis_case_id`) REFERENCES `analysis_cases` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `analysis_case_financial_data` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `analysis_case_id` BIGINT UNSIGNED NOT NULL,
    `financial_base` VARCHAR(30) NOT NULL DEFAULT 'statements',
    `periodicity` VARCHAR(20) NOT NULL DEFAULT 'yearly',
    `historical_periods` INT NOT NULL DEFAULT 3,
    `cutoff_date` DATE DEFAULT NULL,
    `primary_period_label` VARCHAR(60) DEFAULT NULL,
    `comparison_period_label` VARCHAR(60) DEFAULT NULL,
    `source_notes` TEXT DEFAULT NULL,
    `balance_sheet_file_name` VARCHAR(255) DEFAULT NULL,
    `income_statement_file_name` VARCHAR(255) DEFAULT NULL,
    `cash_flow_file_name` VARCHAR(255) DEFAULT NULL,
    `notes_support_file_name` VARCHAR(255) DEFAULT NULL,
    `current_assets` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `non_current_assets` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `current_liabilities` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `non_current_liabilities` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `equity` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `revenue` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `cost_of_sales` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `operating_expenses` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `financing_cost` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `net_income` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `operating_cash_flow` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `financing_cash_flow` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `validated_balance_equation` TINYINT(1) NOT NULL DEFAULT 0,
    `validated_subtotals` TINYINT(1) NOT NULL DEFAULT 0,
    `validated_duplicates` TINYINT(1) NOT NULL DEFAULT 0,
    `validated_negative_values` TINYINT(1) NOT NULL DEFAULT 0,
    `validated_mapping_ready` TINYINT(1) NOT NULL DEFAULT 0,
    `validated_reconciliation_needed` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_analysis_case_financial_data_case_id` (`analysis_case_id`),
    CONSTRAINT `fk_analysis_case_financial_data_case`
        FOREIGN KEY (`analysis_case_id`) REFERENCES `analysis_cases` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `analysis_case_assumptions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `analysis_case_id` BIGINT UNSIGNED NOT NULL,
    `forecast_horizon` VARCHAR(20) NOT NULL DEFAULT '12-months',
    `base_sales` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `growth_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `variable_cost_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `fixed_costs` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `collection_days` INT NOT NULL DEFAULT 30,
    `payment_days` INT NOT NULL DEFAULT 30,
    `inventory_days` INT NOT NULL DEFAULT 0,
    `capex_plan` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `debt_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `interest_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `debt_term_months` INT NOT NULL DEFAULT 0,
    `tax_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `dividend_policy` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `minimum_cash_threshold` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `discount_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `sales_notes` TEXT DEFAULT NULL,
    `financing_notes` TEXT DEFAULT NULL,
    `benchmark_notes` TEXT DEFAULT NULL,
    `scenario_conservative` TINYINT(1) NOT NULL DEFAULT 1,
    `scenario_base` TINYINT(1) NOT NULL DEFAULT 1,
    `scenario_optimistic` TINYINT(1) NOT NULL DEFAULT 1,
    `seed_from_history` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_analysis_case_assumptions_case_id` (`analysis_case_id`),
    CONSTRAINT `fk_analysis_case_assumptions_case`
        FOREIGN KEY (`analysis_case_id`) REFERENCES `analysis_cases` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `analysis_case_report_drafts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `analysis_case_id` BIGINT UNSIGNED NOT NULL,
    `report_title` VARCHAR(180) DEFAULT NULL,
    `report_entity_name` VARCHAR(180) DEFAULT NULL,
    `report_periods` VARCHAR(120) DEFAULT NULL,
    `final_recommendation` VARCHAR(40) NOT NULL DEFAULT 'monitor',
    `overall_conclusion` TEXT DEFAULT NULL,
    `positive_finding_1` VARCHAR(255) DEFAULT NULL,
    `positive_finding_2` VARCHAR(255) DEFAULT NULL,
    `positive_finding_3` VARCHAR(255) DEFAULT NULL,
    `risk_finding_1` VARCHAR(255) DEFAULT NULL,
    `risk_finding_2` VARCHAR(255) DEFAULT NULL,
    `risk_finding_3` VARCHAR(255) DEFAULT NULL,
    `validation_warnings` TEXT DEFAULT NULL,
    `analyst_commentary` TEXT DEFAULT NULL,
    `include_formulas_annex` TINYINT(1) NOT NULL DEFAULT 1,
    `include_scenario_annex` TINYINT(1) NOT NULL DEFAULT 1,
    `include_account_mapping_annex` TINYINT(1) NOT NULL DEFAULT 0,
    `include_movement_summary_annex` TINYINT(1) NOT NULL DEFAULT 0,
    `workflow_draft_generated` TINYINT(1) NOT NULL DEFAULT 0,
    `workflow_reviewed` TINYINT(1) NOT NULL DEFAULT 0,
    `workflow_management_adjusted` TINYINT(1) NOT NULL DEFAULT 0,
    `workflow_approved` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_analysis_case_report_drafts_case_id` (`analysis_case_id`),
    CONSTRAINT `fk_analysis_case_report_drafts_case`
        FOREIGN KEY (`analysis_case_id`) REFERENCES `analysis_cases` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `scenarios` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `analysis_case_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `scenario_type` VARCHAR(30) NOT NULL DEFAULT 'custom',
    `time_horizon_months` INT NOT NULL DEFAULT 12,
    `parent_scenario_id` BIGINT UNSIGNED DEFAULT NULL,
    `is_baseline` TINYINT(1) NOT NULL DEFAULT 0,
    `created_by` VARCHAR(100) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_scenarios_analysis_case_id` (`analysis_case_id`),
    CONSTRAINT `fk_scenario_case`
        FOREIGN KEY (`analysis_case_id`) REFERENCES `analysis_cases` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `scenario_assumptions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `scenario_id` BIGINT UNSIGNED NOT NULL,
    `forecast_horizon` VARCHAR(20) NOT NULL DEFAULT '12-months',
    `base_sales` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `growth_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `variable_cost_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `fixed_costs` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `collection_days` INT NOT NULL DEFAULT 30,
    `payment_days` INT NOT NULL DEFAULT 30,
    `inventory_days` INT NOT NULL DEFAULT 0,
    `capex_plan` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `debt_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `interest_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `debt_term_months` INT NOT NULL DEFAULT 0,
    `tax_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `dividend_policy` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `minimum_cash_threshold` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `discount_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `sales_notes` TEXT DEFAULT NULL,
    `financing_notes` TEXT DEFAULT NULL,
    `benchmark_notes` TEXT DEFAULT NULL,
    `scenario_conservative` TINYINT(1) NOT NULL DEFAULT 0,
    `scenario_base` TINYINT(1) NOT NULL DEFAULT 0,
    `scenario_optimistic` TINYINT(1) NOT NULL DEFAULT 0,
    `seed_from_history` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_scenario_assumptions_scenario_id` (`scenario_id`),
    CONSTRAINT `fk_scenario_assumptions_scenario`
        FOREIGN KEY (`scenario_id`) REFERENCES `scenarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `metric_results` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `analysis_case_id` BIGINT UNSIGNED NOT NULL,
    `scenario_id` BIGINT UNSIGNED DEFAULT NULL,
    `reporting_period_id` BIGINT UNSIGNED DEFAULT NULL,
    `metric_code` VARCHAR(60) NOT NULL,
    `metric_name` VARCHAR(160) NOT NULL,
    `metric_group` VARCHAR(80) NOT NULL,
    `value` DECIMAL(18,4) DEFAULT NULL,
    `unit` VARCHAR(20) DEFAULT NULL,
    `calculation_trace` TEXT DEFAULT NULL,
    `benchmark_value` DECIMAL(18,4) DEFAULT NULL,
    `trend_direction` VARCHAR(20) DEFAULT NULL,
    `source_scope` VARCHAR(40) NOT NULL DEFAULT 'hybrid',
    `generated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_metric_results_case_scenario` (`analysis_case_id`, `scenario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `findings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `analysis_case_id` BIGINT UNSIGNED NOT NULL,
    `scenario_id` BIGINT UNSIGNED DEFAULT NULL,
    `severity` VARCHAR(20) NOT NULL,
    `financial_dimension` VARCHAR(80) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `evidence_summary` TEXT DEFAULT NULL,
    `business_interpretation` TEXT DEFAULT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'generated',
    `system_recommendation` TEXT DEFAULT NULL,
    `analyst_override_text` TEXT DEFAULT NULL,
    `override_reason` TEXT DEFAULT NULL,
    `rule_id` VARCHAR(80) DEFAULT NULL,
    `generated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_findings_case_scenario` (`analysis_case_id`, `scenario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `recommendations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `finding_id` BIGINT UNSIGNED NOT NULL,
    `owner_role` VARCHAR(80) DEFAULT NULL,
    `priority` VARCHAR(20) DEFAULT NULL,
    `recommended_action` TEXT NOT NULL,
    `monitoring_metric` VARCHAR(120) DEFAULT NULL,
    `due_horizon` VARCHAR(40) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_recommendations_finding_id` (`finding_id`),
    CONSTRAINT `fk_recommendation_finding`
        FOREIGN KEY (`finding_id`) REFERENCES `findings` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `statements` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `reporting_period_id` BIGINT UNSIGNED NOT NULL,
    `statement_type` VARCHAR(30) NOT NULL,
    `source_type` VARCHAR(30) NOT NULL DEFAULT 'manual',
    `source_reference` VARCHAR(255) DEFAULT NULL,
    `validation_status` VARCHAR(30) NOT NULL DEFAULT 'draft',
    `created_by` VARCHAR(100) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_statements_reporting_period_id` (`reporting_period_id`),
    CONSTRAINT `fk_statement_period`
        FOREIGN KEY (`reporting_period_id`) REFERENCES `reporting_periods` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `statement_lines` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `statement_id` BIGINT UNSIGNED NOT NULL,
    `raw_account_code` VARCHAR(30) DEFAULT NULL,
    `raw_account_name` VARCHAR(150) NOT NULL,
    `normalized_account_code` VARCHAR(30) DEFAULT NULL,
    `normalized_account_name` VARCHAR(150) DEFAULT NULL,
    `account_group` VARCHAR(60) DEFAULT NULL,
    `amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `sign_convention` VARCHAR(20) NOT NULL DEFAULT 'positive',
    `notes` TEXT DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_statement_lines_statement_id` (`statement_id`),
    CONSTRAINT `fk_statement_line_statement`
        FOREIGN KEY (`statement_id`) REFERENCES `statements` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `report_versions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `analysis_case_id` BIGINT UNSIGNED NOT NULL,
    `report_type` VARCHAR(60) NOT NULL,
    `version_label` VARCHAR(40) NOT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'draft',
    `storage_reference` VARCHAR(255) DEFAULT NULL,
    `generated_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_report_versions_analysis_case_id` (`analysis_case_id`),
    CONSTRAINT `fk_report_case`
        FOREIGN KEY (`analysis_case_id`) REFERENCES `analysis_cases` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
