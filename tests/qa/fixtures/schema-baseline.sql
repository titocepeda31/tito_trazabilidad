-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- QA schema baseline
-- Tiempo de generación: 19-12-2026 a las 18:36:06
-- Versión del servidor: 10.11.20-MariaDB
-- Versión de PHP: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- QA schema baseline
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `access_roles`
--

CREATE TABLE `access_roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(250) NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `access_role_events`
--

CREATE TABLE `access_role_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `event_type` varchar(40) NOT NULL,
  `role_id` bigint(20) UNSIGNED DEFAULT NULL,
  `target_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `details` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `access_role_permissions`
--

CREATE TABLE `access_role_permissions` (
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `permission_code` varchar(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `access_user_branches`
--

CREATE TABLE `access_user_branches` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `access_user_branch_scopes`
--

CREATE TABLE `access_user_branch_scopes` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `access_user_roles`
--

CREATE TABLE `access_user_roles` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `advance_dispatches`
--

CREATE TABLE `advance_dispatches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `reservation_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `test_invoice_attempt_id` bigint(20) UNSIGNED NOT NULL,
  `test_invoice_folio` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `completes_commitment` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `guide_snapshot_json` mediumtext DEFAULT NULL,
  `guide_snapshot_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `guide_request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `guide_payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `guide_created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `guide_created_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `advance_dispatch_items`
--

CREATE TABLE `advance_dispatch_items` (
  `dispatch_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_item_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `stock_movement_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` decimal(14,3) NOT NULL,
  `pending_after` decimal(14,3) NOT NULL,
  `serial_control` tinyint(3) UNSIGNED NOT NULL,
  `known_net_cost_clp` bigint(20) UNSIGNED DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `advance_dispatch_units`
--

CREATE TABLE `advance_dispatch_units` (
  `dispatch_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `serial_number` varchar(120) NOT NULL,
  `net_cost_clp` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `advance_reversal_executions`
--

CREATE TABLE `advance_reversal_executions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `plan_id` bigint(20) UNSIGNED NOT NULL,
  `executed_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `snapshot_json` mediumtext NOT NULL,
  `snapshot_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `executed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `advance_reversal_execution_items`
--

CREATE TABLE `advance_reversal_execution_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `execution_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `sale_item_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `dispatch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `dispatch_key` bigint(20) UNSIGNED GENERATED ALWAYS AS (coalesce(`dispatch_id`,0)) STORED,
  `cancelled_quantity` decimal(14,3) NOT NULL DEFAULT 0.000,
  `returned_quantity` decimal(14,3) NOT NULL DEFAULT 0.000,
  `stock_movement_id` bigint(20) UNSIGNED DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `advance_reversal_execution_units`
--

CREATE TABLE `advance_reversal_execution_units` (
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `execution_item_id` bigint(20) UNSIGNED NOT NULL,
  `dispatch_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `advance_reversal_plans`
--

CREATE TABLE `advance_reversal_plans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `reservation_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `snapshot_json` mediumtext NOT NULL,
  `snapshot_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `reason` varchar(250) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `advance_warranty_terms`
--

CREATE TABLE `advance_warranty_terms` (
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `sale_item_id` bigint(20) UNSIGNED NOT NULL,
  `kind` enum('legal','satisfaction','manufacturer') NOT NULL,
  `policy_id` bigint(20) UNSIGNED DEFAULT NULL,
  `offered` tinyint(3) UNSIGNED DEFAULT NULL,
  `duration_value` int(10) UNSIGNED DEFAULT NULL,
  `duration_unit` enum('days','months','years') DEFAULT NULL,
  `start_event` enum('sale','receipt','installation') NOT NULL,
  `terms` text NOT NULL,
  `manufacturer_name` varchar(150) DEFAULT NULL,
  `activation_status` enum('unknown','not_required','pending') NOT NULL,
  `sold_on` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bank_card_settlements`
--

CREATE TABLE `bank_card_settlements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `bank_entry_id` bigint(20) UNSIGNED NOT NULL,
  `period_month` char(7) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `gross_clp` bigint(20) UNSIGNED NOT NULL,
  `fee_clp` bigint(20) UNSIGNED NOT NULL,
  `net_clp` bigint(20) UNSIGNED NOT NULL,
  `provider_reference` varchar(120) NOT NULL,
  `reason` varchar(250) NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `active_slot` tinyint(3) UNSIGNED DEFAULT 1,
  `reversed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reversed_at` timestamp NULL DEFAULT NULL,
  `reverse_reason` varchar(250) DEFAULT NULL,
  `reverse_request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `reverse_payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bank_card_settlement_lines`
--

CREATE TABLE `bank_card_settlement_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `settlement_id` bigint(20) UNSIGNED NOT NULL,
  `source_kind` enum('sale','credit_payment','advance_receipt','sale_payment_line') NOT NULL,
  `source_id` bigint(20) UNSIGNED NOT NULL,
  `source_on` date NOT NULL,
  `amount_clp` bigint(20) UNSIGNED NOT NULL,
  `active_slot` tinyint(3) UNSIGNED DEFAULT 1
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bank_reconciliation_matches`
--

CREATE TABLE `bank_reconciliation_matches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `bank_entry_id` bigint(20) UNSIGNED NOT NULL,
  `source_kind` enum('sale','credit_payment','advance_receipt','advance_refund','credit_refund','customer_refund','sale_payment_line','sale_refund_line','bank_transfer_receipt') NOT NULL,
  `source_id` bigint(20) UNSIGNED NOT NULL,
  `source_amount_clp` bigint(20) UNSIGNED NOT NULL,
  `source_method` enum('transferencia','tarjeta') NOT NULL,
  `source_direction` enum('in','out') NOT NULL,
  `source_on` date NOT NULL,
  `fee_clp` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `reason` varchar(250) NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `active_slot` tinyint(3) UNSIGNED DEFAULT 1,
  `reversed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reversed_at` timestamp NULL DEFAULT NULL,
  `reverse_reason` varchar(250) DEFAULT NULL,
  `reverse_request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `reverse_payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bank_statement_entries`
--

CREATE TABLE `bank_statement_entries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `account_label` varchar(80) NOT NULL,
  `bank_reference` varchar(120) NOT NULL,
  `booked_on` date NOT NULL,
  `direction` enum('in','out') NOT NULL,
  `amount_clp` bigint(20) UNSIGNED NOT NULL,
  `note` varchar(250) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bank_transfer_allocations`
--

CREATE TABLE `bank_transfer_allocations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `transfer_id` bigint(20) UNSIGNED NOT NULL,
  `batch_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `payment_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reversed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reversed_at` timestamp NULL DEFAULT NULL,
  `reverse_reason` varchar(250) DEFAULT NULL,
  `reverse_request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `reverse_payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bank_transfer_batches`
--

CREATE TABLE `bank_transfer_batches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `transfer_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `applied_clp` bigint(20) UNSIGNED NOT NULL,
  `remaining_clp` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bank_transfer_receipts`
--

CREATE TABLE `bank_transfer_receipts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `bank_entry_id` bigint(20) UNSIGNED NOT NULL,
  `bank_account_key` varchar(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `bank_reference` varchar(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `amount_clp` bigint(20) UNSIGNED NOT NULL,
  `received_on` date NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `cancelled_by` bigint(20) UNSIGNED DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` varchar(250) DEFAULT NULL,
  `cancellation_request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `cancellation_payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bank_transfer_sale_references`
--

CREATE TABLE `bank_transfer_sale_references` (
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `bank_reference` varchar(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `branches`
--

CREATE TABLE `branches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `name` varchar(120) NOT NULL,
  `address` varchar(200) NOT NULL DEFAULT '',
  `city` varchar(100) NOT NULL DEFAULT '',
  `phone` varchar(40) NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `branch_warehouses`
--

CREATE TABLE `branch_warehouses` (
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `brands`
--

CREATE TABLE `brands` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `manufacturer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `businesses`
--

CREATE TABLE `businesses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `business_access_events`
--

CREATE TABLE `business_access_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL,
  `reason` varchar(250) NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `business_access_state`
--

CREATE TABLE `business_access_state` (
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `reason` varchar(250) NOT NULL DEFAULT '',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `business_currency_settings`
--

CREATE TABLE `business_currency_settings` (
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `default_unit` enum('CLP','UF') NOT NULL DEFAULT 'CLP',
  `allow_both` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` bigint(20) UNSIGNED NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `business_profiles`
--

CREATE TABLE `business_profiles` (
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `legal_name` varchar(160) NOT NULL DEFAULT '',
  `tax_id` varchar(16) NOT NULL DEFAULT '',
  `address` varchar(200) NOT NULL DEFAULT '',
  `city` varchar(100) NOT NULL DEFAULT '',
  `email` varchar(160) NOT NULL DEFAULT '',
  `phone` varchar(40) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `business_uf_rates`
--

CREATE TABLE `business_uf_rates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `rate_on` date NOT NULL,
  `clp_per_uf` decimal(12,2) NOT NULL,
  `source_reference` varchar(250) NOT NULL,
  `recorded_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cash_drawers`
--

CREATE TABLE `cash_drawers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(32) NOT NULL,
  `name` varchar(100) NOT NULL,
  `assigned_cashier_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `default_opening_clp` bigint(20) UNSIGNED DEFAULT NULL,
  `opening_fund_set_by` bigint(20) UNSIGNED DEFAULT NULL,
  `opening_fund_set_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cash_drawer_fund_history`
--

CREATE TABLE `cash_drawer_fund_history` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `drawer_id` bigint(20) UNSIGNED NOT NULL,
  `previous_clp` bigint(20) UNSIGNED DEFAULT NULL,
  `new_clp` bigint(20) UNSIGNED NOT NULL,
  `changed_by` bigint(20) UNSIGNED NOT NULL,
  `actor_email` varchar(254) NOT NULL,
  `reason` varchar(250) NOT NULL,
  `changed_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cash_movements`
--

CREATE TABLE `cash_movements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `cash_session_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `movement_type` enum('cash_sale','credit_payment','customer_refund','credit_refund','withdrawal','addition','quote_advance','quote_advance_refund') NOT NULL,
  `amount_delta_clp` bigint(20) NOT NULL,
  `source_sale_id` bigint(20) UNSIGNED DEFAULT NULL,
  `source_credit_payment_id` bigint(20) UNSIGNED DEFAULT NULL,
  `source_customer_return_id` bigint(20) UNSIGNED DEFAULT NULL,
  `source_credit_refund_id` bigint(20) UNSIGNED DEFAULT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `reference` varchar(120) DEFAULT NULL,
  `reason` varchar(250) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `source_quote_advance_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cash_policy`
--

CREATE TABLE `cash_policy` (
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `require_open_session` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` bigint(20) UNSIGNED NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cash_sessions`
--

CREATE TABLE `cash_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `drawer_id` bigint(20) UNSIGNED NOT NULL,
  `cashier_id` bigint(20) UNSIGNED NOT NULL,
  `opened_by` bigint(20) UNSIGNED NOT NULL,
  `open_request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `opening_clp` bigint(20) NOT NULL,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `opened_at` datetime NOT NULL DEFAULT current_timestamp(),
  `closed_at` datetime DEFAULT NULL,
  `closing_counted_clp` bigint(20) DEFAULT NULL,
  `closing_expected_clp` bigint(20) DEFAULT NULL,
  `closing_difference_clp` bigint(20) DEFAULT NULL,
  `closing_reason` varchar(250) DEFAULT NULL,
  `closed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `active_drawer_id` bigint(20) UNSIGNED GENERATED ALWAYS AS (case when `status` = 'open' then `drawer_id` else NULL end) STORED,
  `active_cashier_id` bigint(20) UNSIGNED GENERATED ALWAYS AS (case when `status` = 'open' then `cashier_id` else NULL end) STORED,
  `opening_authorized_by` bigint(20) UNSIGNED DEFAULT NULL,
  `opening_authorized_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `client_import_batches`
--

CREATE TABLE `client_import_batches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `total_rows` int(10) UNSIGNED NOT NULL,
  `created_count` int(10) UNSIGNED NOT NULL,
  `skipped_count` int(10) UNSIGNED NOT NULL,
  `result_json` mediumtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `credit_accounts`
--

CREATE TABLE `credit_accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `original_total_clp` bigint(20) UNSIGNED NOT NULL,
  `status` enum('active','voided') NOT NULL DEFAULT 'active',
  `due_date` date DEFAULT NULL,
  `notes` varchar(250) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `credit_adjustments`
--

CREATE TABLE `credit_adjustments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `kind` enum('return','void') NOT NULL,
  `return_kind` enum('commercial','warranty') NOT NULL,
  `reason` varchar(250) NOT NULL,
  `amount_clp` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `credit_adjustment_items`
--

CREATE TABLE `credit_adjustment_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `adjustment_id` bigint(20) UNSIGNED NOT NULL,
  `sale_item_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` decimal(14,3) NOT NULL,
  `amount_clp` bigint(20) UNSIGNED NOT NULL,
  `restocked` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `credit_cheques`
--

CREATE TABLE `credit_cheques` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `bank_name` varchar(80) NOT NULL,
  `cheque_number` varchar(60) NOT NULL,
  `amount_clp` bigint(20) UNSIGNED NOT NULL,
  `cheque_on` date NOT NULL,
  `received_on` date NOT NULL,
  `expected_collection_on` date NOT NULL,
  `status` enum('received','deposited','collected','rejected','cancelled') NOT NULL DEFAULT 'received',
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `credit_cheque_collections`
--

CREATE TABLE `credit_cheque_collections` (
  `cheque_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `payment_id` bigint(20) UNSIGNED NOT NULL,
  `collected_by` bigint(20) UNSIGNED NOT NULL,
  `collected_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `credit_cheque_events`
--

CREATE TABLE `credit_cheque_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `cheque_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `previous_status` varchar(16) DEFAULT NULL,
  `new_status` varchar(16) NOT NULL,
  `reference` varchar(120) DEFAULT NULL,
  `reason` varchar(250) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `credit_initial_payment_lines`
--

CREATE TABLE `credit_initial_payment_lines` (
  `payment_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `line_number` smallint(5) UNSIGNED NOT NULL,
  `instrument` varchar(24) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `credit_installment_plans`
--

CREATE TABLE `credit_installment_plans` (
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `initial_payment_id` bigint(20) UNSIGNED NOT NULL,
  `initial_payment_clp` bigint(20) UNSIGNED NOT NULL,
  `installments_json` text NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `credit_payments`
--

CREATE TABLE `credit_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `amount_clp` bigint(20) UNSIGNED NOT NULL,
  `method` enum('efectivo','transferencia','tarjeta','otro') NOT NULL,
  `reference` varchar(120) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `cash_session_id` bigint(20) UNSIGNED DEFAULT NULL,
  `advance_quote_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `credit_refunds`
--

CREATE TABLE `credit_refunds` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `amount_clp` bigint(20) UNSIGNED NOT NULL,
  `method` enum('efectivo','transferencia','tarjeta','otro') NOT NULL,
  `reference` varchar(120) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `cash_session_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `credit_refund_payment_links`
--

CREATE TABLE `credit_refund_payment_links` (
  `refund_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `payment_id` bigint(20) UNSIGNED NOT NULL,
  `instrument` varchar(24) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `credit_sale_approvals`
--

CREATE TABLE `credit_sale_approvals` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `cashier_id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `cash_session_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) NOT NULL,
  `payload_hash` char(64) NOT NULL,
  `snapshot_json` text NOT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'pending',
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `decided_by` bigint(20) UNSIGNED DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `decision_reason` varchar(250) DEFAULT NULL,
  `used_sale_id` bigint(20) UNSIGNED DEFAULT NULL,
  `used_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `credit_uf_accounts`
--

CREATE TABLE `credit_uf_accounts` (
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_snapshot_id` bigint(20) UNSIGNED NOT NULL,
  `principal_uf` decimal(23,6) NOT NULL,
  `origin_date` date NOT NULL,
  `origin_uf_rate_id` bigint(20) UNSIGNED NOT NULL,
  `origin_reference_clp` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `credit_uf_payment_snapshots`
--

CREATE TABLE `credit_uf_payment_snapshots` (
  `payment_id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `paid_on` date NOT NULL,
  `uf_rate_id` bigint(20) UNSIGNED NOT NULL,
  `clp_per_uf` decimal(12,2) NOT NULL,
  `amount_clp` bigint(20) UNSIGNED NOT NULL,
  `before_uf` decimal(23,6) NOT NULL,
  `paid_uf` decimal(23,6) NOT NULL,
  `remaining_uf` decimal(23,6) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `customer_returns`
--

CREATE TABLE `customer_returns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `return_kind` enum('commercial','warranty') NOT NULL,
  `item_condition` enum('resellable','defective') NOT NULL,
  `resolution` enum('refund','exchange','repair') NOT NULL,
  `reason` varchar(250) NOT NULL,
  `amount_clp` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `refund_status` enum('pending','confirmed','not_applicable') NOT NULL DEFAULT 'pending',
  `refund_method` enum('efectivo','transferencia','tarjeta','otro') DEFAULT NULL,
  `refund_reference` varchar(120) DEFAULT NULL,
  `refunded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `refunded_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `refund_cash_session_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Disparadores `customer_returns`
--
DELIMITER $$
CREATE TRIGGER `tito_prevent_return_credit_sale` BEFORE INSERT ON `customer_returns` FOR EACH ROW BEGIN
 IF EXISTS(SELECT 1 FROM credit_accounts WHERE sale_id=NEW.sale_id LIMIT 1)
 THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='La devolucion a credito requiere ajuste de cuenta por cobrar';
 END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `customer_return_assessments`
--

CREATE TABLE `customer_return_assessments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) NOT NULL,
  `payload_hash` char(64) NOT NULL,
  `outcome` varchar(24) NOT NULL,
  `observations` varchar(1000) NOT NULL,
  `evidence_reference` varchar(250) DEFAULT NULL,
  `custody` varchar(24) NOT NULL,
  `items_json` mediumtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `customer_return_items`
--

CREATE TABLE `customer_return_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `return_id` bigint(20) UNSIGNED NOT NULL,
  `sale_item_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` decimal(14,3) NOT NULL,
  `unit_price_clp` bigint(20) UNSIGNED NOT NULL,
  `amount_clp` bigint(20) UNSIGNED NOT NULL,
  `restocked` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `discount_authorization_failures`
--

CREATE TABLE `discount_authorization_failures` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `cashier_id` bigint(20) UNSIGNED NOT NULL,
  `attempted_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_attempt_reviews`
--

CREATE TABLE `dte_attempt_reviews` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_kind` enum('sale','nc','nd','guide','lab','sandbox') NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `attempt_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `attempt_status` varchar(32) NOT NULL,
  `decision` enum('escalated','provider_issued','provider_no_issue','lab_release_approved') NOT NULL,
  `ticket` varchar(160) NOT NULL,
  `evidence` mediumtext NOT NULL,
  `reported_folio` bigint(20) UNSIGNED DEFAULT NULL,
  `review_of_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_card_sale_evidence`
--

CREATE TABLE `dte_card_sale_evidence` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `policy_id` bigint(20) UNSIGNED NOT NULL,
  `document_type` smallint(5) UNSIGNED NOT NULL,
  `document_route` enum('tito','voucher','external') NOT NULL,
  `paid_on` date NOT NULL,
  `amount_clp` bigint(20) UNSIGNED NOT NULL,
  `terminal_alias` varchar(80) NOT NULL,
  `operation_reference` varchar(120) NOT NULL,
  `authorization_code` varchar(80) DEFAULT NULL,
  `external_folio` varchar(30) DEFAULT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_commercial_attempts`
--

CREATE TABLE `dte_commercial_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `draft_id` bigint(20) UNSIGNED NOT NULL,
  `review_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `idempotency_key` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_json` mediumtext NOT NULL,
  `issuer_rut` varchar(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `recipient_rut` varchar(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `document_type` smallint(5) UNSIGNED NOT NULL,
  `issue_on` date NOT NULL,
  `total_clp` bigint(20) UNSIGNED NOT NULL,
  `status` enum('reserved','provider_confirmed','uncertain','rejected_review') NOT NULL DEFAULT 'reserved',
  `http_status` smallint(5) UNSIGNED DEFAULT NULL,
  `provider_token` varchar(250) DEFAULT NULL,
  `folio` bigint(20) UNSIGNED DEFAULT NULL,
  `provider_code` varchar(30) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `finished_at` datetime DEFAULT NULL,
  `active_slot` tinyint(3) UNSIGNED DEFAULT 1,
  `previous_attempt_id` bigint(20) UNSIGNED DEFAULT NULL,
  `retry_id` bigint(20) UNSIGNED DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_commercial_mail`
--

CREATE TABLE `dte_commercial_mail` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `document_type` smallint(5) UNSIGNED NOT NULL,
  `issuer_rut` varchar(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `folio` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `sender` varchar(254) NOT NULL,
  `recipient` varchar(254) NOT NULL,
  `pdf_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `xml_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `message_id` varchar(254) NOT NULL,
  `status` enum('reserved','submitted','uncertain') NOT NULL DEFAULT 'reserved',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `finished_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_commercial_queries`
--

CREATE TABLE `dte_commercial_queries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `page_number` int(10) UNSIGNED NOT NULL,
  `result_status` varchar(32) NOT NULL,
  `http_status` smallint(5) UNSIGNED DEFAULT NULL,
  `result_json` mediumtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_commercial_reconciliations`
--

CREATE TABLE `dte_commercial_reconciliations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `original_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `xml_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `xml_bytes` mediumblob NOT NULL,
  `byte_size` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_config_versions`
--

CREATE TABLE `dte_config_versions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `provider` enum('openfactura') NOT NULL DEFAULT 'openfactura',
  `issuer_json` text NOT NULL,
  `price_basis` enum('unknown','gross','net') NOT NULL DEFAULT 'unknown',
  `evidence_reference` varchar(250) NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_credit_note_discards`
--

CREATE TABLE `dte_credit_note_discards` (
  `draft_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `original_id` bigint(20) UNSIGNED NOT NULL,
  `draft_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `reason` varchar(500) NOT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_credit_note_drafts`
--

CREATE TABLE `dte_credit_note_drafts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `original_id` bigint(20) UNSIGNED NOT NULL,
  `source_kind` enum('customer_return','credit_adjustment') NOT NULL,
  `source_id` bigint(20) UNSIGNED NOT NULL,
  `reference_code` tinyint(3) UNSIGNED NOT NULL,
  `total_clp` bigint(20) UNSIGNED NOT NULL,
  `snapshot_json` mediumtext NOT NULL,
  `snapshot_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `active_slot` tinyint(3) UNSIGNED DEFAULT 1
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_debit_note_discards`
--

CREATE TABLE `dte_debit_note_discards` (
  `draft_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `reason` varchar(500) NOT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `draft_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_debit_note_drafts`
--

CREATE TABLE `dte_debit_note_drafts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `original_id` bigint(20) UNSIGNED NOT NULL,
  `verification_id` bigint(20) UNSIGNED NOT NULL,
  `active_slot` tinyint(3) UNSIGNED DEFAULT 1,
  `total_clp` bigint(20) UNSIGNED NOT NULL,
  `snapshot_json` mediumtext NOT NULL,
  `snapshot_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_dispatch_guide_drafts`
--

CREATE TABLE `dte_dispatch_guide_drafts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `dispatch_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `config_id` bigint(20) UNSIGNED NOT NULL,
  `active_slot` tinyint(3) UNSIGNED DEFAULT 1,
  `snapshot_json` mediumtext NOT NULL,
  `snapshot_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `discarded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `discarded_at` datetime DEFAULT NULL,
  `discard_reason` varchar(500) DEFAULT NULL,
  `discard_evidence` varchar(250) DEFAULT NULL,
  `discard_request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `discard_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_documents`
--

CREATE TABLE `dte_documents` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `active_sale_id` bigint(20) UNSIGNED DEFAULT NULL,
  `config_id` bigint(20) UNSIGNED NOT NULL,
  `document_type` smallint(5) UNSIGNED NOT NULL,
  `status` enum('draft','discarded') NOT NULL DEFAULT 'draft',
  `snapshot_json` mediumtext NOT NULL,
  `commercial_total_clp` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `discarded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `discarded_at` datetime DEFAULT NULL,
  `discard_reason` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_external_credit_notes`
--

CREATE TABLE `dte_external_credit_notes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `original_id` bigint(20) UNSIGNED NOT NULL,
  `draft_id` bigint(20) UNSIGNED NOT NULL,
  `verification_id` bigint(20) UNSIGNED NOT NULL,
  `issuer_rut` varchar(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `folio` bigint(20) UNSIGNED NOT NULL,
  `issue_on` date NOT NULL,
  `net_clp` bigint(20) UNSIGNED NOT NULL,
  `exempt_clp` bigint(20) UNSIGNED NOT NULL,
  `vat_clp` bigint(20) UNSIGNED NOT NULL,
  `total_clp` bigint(20) UNSIGNED NOT NULL,
  `snapshot_json` mediumtext NOT NULL,
  `snapshot_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `source` enum('external_manual','openfactura') NOT NULL DEFAULT 'external_manual'
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_guide_attempts`
--

CREATE TABLE `dte_guide_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `dispatch_id` bigint(20) UNSIGNED NOT NULL,
  `draft_id` bigint(20) UNSIGNED NOT NULL,
  `review_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `idempotency_key` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_json` mediumtext NOT NULL,
  `logistics_json` mediumtext NOT NULL,
  `issuer_rut` varchar(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `issue_on` date NOT NULL,
  `status` enum('reserved','provider_confirmed','uncertain','rejected_review') NOT NULL DEFAULT 'reserved',
  `folio` bigint(20) UNSIGNED DEFAULT NULL,
  `http_status` smallint(5) UNSIGNED DEFAULT NULL,
  `provider_token` varchar(250) DEFAULT NULL,
  `provider_code` varchar(30) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `finished_at` datetime DEFAULT NULL,
  `active_slot` tinyint(3) UNSIGNED DEFAULT 1,
  `previous_attempt_id` bigint(20) UNSIGNED DEFAULT NULL,
  `retry_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_guide_queries`
--

CREATE TABLE `dte_guide_queries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `page_number` int(10) UNSIGNED NOT NULL,
  `result_status` varchar(32) NOT NULL,
  `http_status` smallint(5) UNSIGNED DEFAULT NULL,
  `result_json` mediumtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_guide_reconciliations`
--

CREATE TABLE `dte_guide_reconciliations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `xml_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `xml_bytes` mediumblob NOT NULL,
  `byte_size` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_lab_attempts`
--

CREATE TABLE `dte_lab_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `case_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `idempotency_key` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_json` mediumtext NOT NULL,
  `sandbox_rut` varchar(16) NOT NULL,
  `document_type` smallint(5) UNSIGNED NOT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `issue_on` date NOT NULL,
  `status` enum('reserved','provider_confirmed','uncertain') NOT NULL DEFAULT 'reserved',
  `http_status` smallint(5) UNSIGNED DEFAULT NULL,
  `provider_token` varchar(250) DEFAULT NULL,
  `folio` bigint(20) UNSIGNED DEFAULT NULL,
  `provider_code` varchar(30) DEFAULT NULL,
  `xml_bytes` mediumblob DEFAULT NULL,
  `xml_sha256` char(64) DEFAULT NULL,
  `pdf_bytes` mediumblob DEFAULT NULL,
  `pdf_sha256` char(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `finished_at` datetime DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_lab_queries`
--

CREATE TABLE `dte_lab_queries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `result_json` mediumtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_nc_attempts`
--

CREATE TABLE `dte_nc_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `original_id` bigint(20) UNSIGNED NOT NULL,
  `draft_id` bigint(20) UNSIGNED NOT NULL,
  `verification_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `idempotency_key` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_json` mediumtext NOT NULL,
  `issuer_rut` varchar(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `issue_on` date NOT NULL,
  `status` enum('reserved','provider_confirmed','uncertain','rejected_review') NOT NULL DEFAULT 'reserved',
  `folio` bigint(20) UNSIGNED DEFAULT NULL,
  `http_status` smallint(5) UNSIGNED DEFAULT NULL,
  `provider_token` varchar(250) DEFAULT NULL,
  `provider_code` varchar(30) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `finished_at` datetime DEFAULT NULL,
  `active_slot` tinyint(3) UNSIGNED DEFAULT 1,
  `previous_attempt_id` bigint(20) UNSIGNED DEFAULT NULL,
  `retry_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_nc_queries`
--

CREATE TABLE `dte_nc_queries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `page_number` int(10) UNSIGNED NOT NULL,
  `result_status` varchar(32) NOT NULL,
  `http_status` smallint(5) UNSIGNED DEFAULT NULL,
  `result_json` mediumtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_nc_reconciliations`
--

CREATE TABLE `dte_nc_reconciliations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `external_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `xml_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `xml_bytes` mediumblob NOT NULL,
  `byte_size` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_nd_attempts`
--

CREATE TABLE `dte_nd_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `original_id` bigint(20) UNSIGNED NOT NULL,
  `draft_id` bigint(20) UNSIGNED NOT NULL,
  `verification_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `idempotency_key` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_json` mediumtext NOT NULL,
  `issuer_rut` varchar(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `issue_on` date NOT NULL,
  `status` enum('reserved','provider_confirmed','uncertain','rejected_review') NOT NULL DEFAULT 'reserved',
  `folio` bigint(20) UNSIGNED DEFAULT NULL,
  `http_status` smallint(5) UNSIGNED DEFAULT NULL,
  `provider_token` varchar(250) DEFAULT NULL,
  `provider_code` varchar(30) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `finished_at` datetime DEFAULT NULL,
  `active_slot` tinyint(3) UNSIGNED DEFAULT 1,
  `previous_attempt_id` bigint(20) UNSIGNED DEFAULT NULL,
  `retry_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_nd_queries`
--

CREATE TABLE `dte_nd_queries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `page_number` int(10) UNSIGNED NOT NULL,
  `result_status` varchar(32) NOT NULL,
  `http_status` smallint(5) UNSIGNED DEFAULT NULL,
  `result_json` mediumtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_nd_reconciliations`
--

CREATE TABLE `dte_nd_reconciliations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `xml_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `xml_bytes` mediumblob NOT NULL,
  `byte_size` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_original_documents`
--

CREATE TABLE `dte_original_documents` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `draft_id` bigint(20) UNSIGNED NOT NULL,
  `review_id` bigint(20) UNSIGNED NOT NULL,
  `environment` enum('production') NOT NULL DEFAULT 'production',
  `source` enum('external_manual','openfactura') NOT NULL DEFAULT 'external_manual',
  `verification_status` enum('pending_verification') NOT NULL DEFAULT 'pending_verification',
  `issuer_rut` varchar(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `recipient_rut` varchar(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `document_type` smallint(5) UNSIGNED NOT NULL,
  `folio` bigint(20) UNSIGNED NOT NULL,
  `issue_on` date NOT NULL,
  `net_clp` bigint(20) UNSIGNED NOT NULL,
  `exempt_clp` bigint(20) UNSIGNED NOT NULL,
  `vat_clp` bigint(20) UNSIGNED NOT NULL,
  `total_clp` bigint(20) UNSIGNED NOT NULL,
  `original_json` mediumtext NOT NULL,
  `original_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_original_verifications`
--

CREATE TABLE `dte_original_verifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `original_id` bigint(20) UNSIGNED NOT NULL,
  `original_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `previous_id` bigint(20) UNSIGNED DEFAULT NULL,
  `local_status` enum('pending','matched','observed') NOT NULL,
  `reported_status` enum('not_checked','accepted','accepted_with_observations','rejected','other') NOT NULL,
  `reported_source` enum('none','sii','provider') NOT NULL,
  `checked_on` date NOT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `notes` varchar(500) NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_payment_policies`
--

CREATE TABLE `dte_payment_policies` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `effective_on` date NOT NULL,
  `invoices_enabled` tinyint(1) NOT NULL,
  `receipts_enabled` tinyint(1) NOT NULL,
  `card_provider` enum('transbank','getnet','sumup','other') NOT NULL,
  `other_provider` varchar(80) DEFAULT NULL,
  `sii_receipt_model` enum('voucher','always_receipt') NOT NULL,
  `card_receipt_issuer` enum('voucher','external','tito') NOT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_retry_decisions`
--

CREATE TABLE `dte_retry_decisions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `retry_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `request_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `decision` enum('approved_for_preparation','denied') NOT NULL,
  `evidence` mediumtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_retry_requests`
--

CREATE TABLE `dte_retry_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_kind` enum('sale','nc','nd','guide') NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `review_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `request_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `attempt_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `prior_status` varchar(32) NOT NULL,
  `ticket` varchar(160) NOT NULL,
  `evidence` mediumtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_review_associations`
--

CREATE TABLE `dte_review_associations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_kind` enum('sale','nc','nd','guide') NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `check_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `request_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `attempt_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `prior_status` varchar(32) NOT NULL,
  `issuer_rut` varchar(16) NOT NULL,
  `document_type` smallint(5) UNSIGNED NOT NULL,
  `folio` bigint(20) UNSIGNED NOT NULL,
  `xml_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `evidence` mediumtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_review_folio_checks`
--

CREATE TABLE `dte_review_folio_checks` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_kind` enum('sale','nc','nd','guide') NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `review_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `issuer_rut` varchar(16) NOT NULL,
  `document_type` smallint(5) UNSIGNED NOT NULL,
  `folio` bigint(20) UNSIGNED NOT NULL,
  `xml_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `xml_bytes` mediumblob NOT NULL,
  `byte_size` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_sale_test_attempts`
--

CREATE TABLE `dte_sale_test_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `source_key` varchar(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `idempotency_key` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_json` mediumtext NOT NULL,
  `snapshot_json` mediumtext NOT NULL,
  `snapshot_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `sandbox_rut` varchar(16) NOT NULL,
  `document_type` smallint(5) UNSIGNED NOT NULL,
  `issue_on` date NOT NULL,
  `status` enum('reserved','provider_confirmed','uncertain') NOT NULL DEFAULT 'reserved',
  `http_status` smallint(5) UNSIGNED DEFAULT NULL,
  `provider_token` varchar(250) DEFAULT NULL,
  `folio` bigint(20) UNSIGNED DEFAULT NULL,
  `provider_code` varchar(30) DEFAULT NULL,
  `xml_bytes` mediumblob DEFAULT NULL,
  `xml_sha256` char(64) DEFAULT NULL,
  `pdf_bytes` mediumblob DEFAULT NULL,
  `pdf_sha256` char(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `finished_at` datetime DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_sandbox_attempts`
--

CREATE TABLE `dte_sandbox_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `idempotency_key` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_json` mediumtext NOT NULL,
  `sandbox_rut` varchar(16) NOT NULL,
  `document_type` smallint(5) UNSIGNED NOT NULL DEFAULT 33,
  `issue_on` date NOT NULL,
  `status` enum('reserved','provider_confirmed','uncertain') NOT NULL DEFAULT 'reserved',
  `http_status` smallint(5) UNSIGNED DEFAULT NULL,
  `provider_token` varchar(250) DEFAULT NULL,
  `sandbox_folio` bigint(20) UNSIGNED DEFAULT NULL,
  `provider_code` varchar(30) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `finished_at` datetime DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_sandbox_files`
--

CREATE TABLE `dte_sandbox_files` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `file_kind` enum('xml','pdf') NOT NULL,
  `content` mediumblob NOT NULL,
  `byte_size` int(10) UNSIGNED NOT NULL,
  `sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `origin_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `sandbox_folio` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_sandbox_queries`
--

CREATE TABLE `dte_sandbox_queries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `page_number` int(10) UNSIGNED NOT NULL,
  `result_status` enum('provider_error','invalid_response','candidates','token_match','confirmed_match','no_match','recovered','conflict') NOT NULL,
  `http_status` smallint(5) UNSIGNED DEFAULT NULL,
  `result_json` mediumtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dte_tax_reviews`
--

CREATE TABLE `dte_tax_reviews` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `document_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `result_status` enum('observed','reconciled') NOT NULL,
  `result_json` mediumtext NOT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `goods_receipts`
--

CREATE TABLE `goods_receipts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `entered_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `supplier_name` varchar(150) NOT NULL,
  `document_type` enum('factura','guia','boleta','sin_documento') NOT NULL DEFAULT 'sin_documento',
  `document_number` varchar(80) DEFAULT NULL,
  `received_at` date NOT NULL,
  `total_cost_clp` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `goods_receipt_items`
--

CREATE TABLE `goods_receipt_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `receipt_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_name_snapshot` varchar(120) NOT NULL,
  `quantity` decimal(14,3) NOT NULL,
  `unit_cost_clp` bigint(20) UNSIGNED NOT NULL,
  `line_total_clp` bigint(20) UNSIGNED NOT NULL,
  `stock_before` decimal(14,3) NOT NULL,
  `stock_after` decimal(14,3) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `habitual_clients`
--

CREATE TABLE `habitual_clients` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `phone` varchar(80) DEFAULT NULL,
  `notes` varchar(300) DEFAULT NULL,
  `credit_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `credit_limit_clp` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `client_type` varchar(12) DEFAULT NULL,
  `rut` varchar(16) DEFAULT NULL,
  `business_activity` varchar(150) DEFAULT NULL,
  `address` varchar(200) DEFAULT NULL,
  `commune` varchar(100) DEFAULT NULL,
  `contact_name` varchar(150) DEFAULT NULL,
  `billing_email` varchar(254) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `manufacturers`
--

CREATE TABLE `manufacturers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `country` varchar(100) NOT NULL DEFAULT '',
  `website` varchar(250) NOT NULL DEFAULT '',
  `email` varchar(160) NOT NULL DEFAULT '',
  `phone` varchar(40) NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `monthly_collection_closures`
--

CREATE TABLE `monthly_collection_closures` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `period_month` char(7) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `revision` int(10) UNSIGNED NOT NULL,
  `report_json` longtext NOT NULL,
  `report_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `closed_by` bigint(20) UNSIGNED NOT NULL,
  `close_reason` varchar(250) NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `monthly_collection_reopenings`
--

CREATE TABLE `monthly_collection_reopenings` (
  `closure_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `reopened_by` bigint(20) UNSIGNED NOT NULL,
  `reason` varchar(250) NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `onesignal_push_subscriptions`
--

CREATE TABLE `onesignal_push_subscriptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `admin_user_id` bigint(20) UNSIGNED NOT NULL,
  `subscription_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `origin_catalog_events`
--

CREATE TABLE `origin_catalog_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `entity_type` varchar(30) NOT NULL,
  `entity_id` bigint(20) UNSIGNED NOT NULL,
  `details` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `platform_business_creations`
--

CREATE TABLE `platform_business_creations` (
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `admin_user_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `platform_sessions`
--

CREATE TABLE `platform_sessions` (
  `token_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `key_fingerprint` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pos_client_requests`
--

CREATE TABLE `pos_client_requests` (
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `cash_session_id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `payload_hash` char(64) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pos_staff_events`
--

CREATE TABLE `pos_staff_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `event_type` varchar(45) NOT NULL,
  `sale_id` bigint(20) UNSIGNED DEFAULT NULL,
  `client_id` bigint(20) UNSIGNED DEFAULT NULL,
  `amount_clp` bigint(20) UNSIGNED DEFAULT NULL,
  `description` varchar(250) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pos_staff_permissions`
--

CREATE TABLE `pos_staff_permissions` (
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `can_approve_discounts` tinyint(1) NOT NULL DEFAULT 0,
  `can_sell_credit` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` bigint(20) UNSIGNED NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pos_staff_permission_changes`
--

CREATE TABLE `pos_staff_permission_changes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `target_user_id` bigint(20) UNSIGNED NOT NULL,
  `changed_by` bigint(20) UNSIGNED NOT NULL,
  `old_discounts` tinyint(1) NOT NULL,
  `new_discounts` tinyint(1) NOT NULL,
  `old_credit` tinyint(1) NOT NULL,
  `new_credit` tinyint(1) NOT NULL,
  `changed_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pos_terminals`
--

CREATE TABLE `pos_terminals` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `activated_by` bigint(20) UNSIGNED NOT NULL,
  `kind` enum('fixed','shift','permanent') NOT NULL,
  `label` varchar(80) NOT NULL,
  `token_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `activated_at` datetime NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `revoked_by` bigint(20) UNSIGNED DEFAULT NULL,
  `registered_only` tinyint(1) NOT NULL DEFAULT 0,
  `archived_at` datetime DEFAULT NULL,
  `archived_by` bigint(20) UNSIGNED DEFAULT NULL,
  `cash_drawer_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pos_terminal_pairings`
--

CREATE TABLE `pos_terminal_pairings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `kind` enum('fixed','shift','permanent') NOT NULL,
  `label` varchar(80) NOT NULL,
  `code_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `redeemed_at` datetime DEFAULT NULL,
  `redeemed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `target_terminal_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pos_terminal_policy`
--

CREATE TABLE `pos_terminal_policy` (
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `enforce_registered_terminal` tinyint(1) NOT NULL DEFAULT 0,
  `changed_by` bigint(20) UNSIGNED NOT NULL,
  `changed_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `products`
--

CREATE TABLE `products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `sku` varchar(50) DEFAULT NULL,
  `barcode` varchar(50) DEFAULT NULL,
  `price_clp` bigint(20) UNSIGNED NOT NULL,
  `sale_unit` enum('unidad','kg','litro') NOT NULL DEFAULT 'unidad',
  `stock_qty` decimal(14,3) NOT NULL DEFAULT 0.000,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `category_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Disparadores `products`
--
DELIMITER $$
CREATE TRIGGER `tito_uf_catalog_block_legacy_update` BEFORE UPDATE ON `products` FOR EACH ROW BEGIN
 IF NEW.price_clp<>OLD.price_clp AND COALESCE((SELECT price_unit FROM maderas7_ttrazabilidad.product_commercial_prices WHERE business_id=OLD.business_id AND product_id=OLD.id ORDER BY id DESC LIMIT 1),'CLP')='UF'
 AND NEW.price_clp<>COALESCE((SELECT reference_clp FROM maderas7_ttrazabilidad.product_commercial_prices WHERE business_id=OLD.business_id AND product_id=OLD.id ORDER BY id DESC LIMIT 1),OLD.price_clp) THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Producto UF: cambia la unidad o el precio desde el catálogo comercial.';
 END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tpos_product_creation_audit` AFTER INSERT ON `products` FOR EACH ROW BEGIN
  DECLARE audit_actor BIGINT UNSIGNED DEFAULT NULL;
  DECLARE audit_origin VARCHAR(20) DEFAULT 'otro';
  IF @tito_product_creator_id IS NOT NULL
     AND @tito_product_creator_business = NEW.business_id
  THEN
    SET audit_actor=(SELECT u.id FROM users u
      WHERE u.id=@tito_product_creator_id AND u.business_id=NEW.business_id
      LIMIT 1);
    IF audit_actor IS NOT NULL
       AND @tito_product_creator_origin IN ('manual','excel','mercaderia')
    THEN
      SET audit_origin=@tito_product_creator_origin;
    END IF;
  END IF;
  INSERT INTO product_creation_audit(
    business_id,product_id,created_by,origin,name_snapshot,sku_snapshot,
    barcode_snapshot,price_clp,sale_unit,stock_initial_qty
  ) VALUES (
    NEW.business_id,NEW.id,audit_actor,audit_origin,NEW.name,NEW.sku,
    NEW.barcode,NEW.price_clp,NEW.sale_unit,NEW.stock_qty
  );
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tpos_products_warehouse_insert` AFTER INSERT ON `products` FOR EACH ROW BEGIN
  INSERT INTO warehouse_stocks(business_id,warehouse_id,product_id,qty)
    SELECT NEW.business_id,w.id,NEW.id,CASE WHEN w.code='local' THEN NEW.stock_qty ELSE 0 END
    FROM warehouses w WHERE w.business_id=NEW.business_id;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tpos_products_warehouse_update` AFTER UPDATE ON `products` FOR EACH ROW BEGIN
  IF NEW.stock_qty<>OLD.stock_qty THEN
    UPDATE warehouse_stocks ws JOIN warehouses w ON w.id=ws.warehouse_id AND w.business_id=NEW.business_id
      SET ws.qty=ws.qty+(NEW.stock_qty-OLD.stock_qty)
      WHERE ws.business_id=NEW.business_id AND ws.product_id=NEW.id AND w.code='local';
    IF ROW_COUNT()<>1 THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Stock local no disponible o inconsistente';
    END IF;
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `product_categories`
--

CREATE TABLE `product_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `product_changes`
--

CREATE TABLE `product_changes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `changed_by` bigint(20) UNSIGNED NOT NULL,
  `old_values_json` longtext NOT NULL,
  `new_values_json` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `product_commercial_prices`
--

CREATE TABLE `product_commercial_prices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `price_unit` enum('CLP','UF') NOT NULL,
  `source_amount` decimal(15,4) NOT NULL,
  `source_basis` enum('net','gross') NOT NULL,
  `tax_treatment` enum('vat19','exempt','non_taxable') NOT NULL,
  `final_amount` decimal(17,6) NOT NULL,
  `reference_clp` bigint(20) UNSIGNED NOT NULL,
  `uf_rate_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reference_date` date DEFAULT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `product_creation_audit`
--

CREATE TABLE `product_creation_audit` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `origin` enum('manual','excel','mercaderia','otro') NOT NULL DEFAULT 'otro',
  `name_snapshot` varchar(120) NOT NULL,
  `sku_snapshot` varchar(50) DEFAULT NULL,
  `barcode_snapshot` varchar(50) DEFAULT NULL,
  `price_clp` bigint(20) UNSIGNED NOT NULL,
  `sale_unit` enum('unidad','kg','litro') NOT NULL,
  `stock_initial_qty` decimal(14,3) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `product_import_chunks`
--

CREATE TABLE `product_import_chunks` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `import_id` char(36) NOT NULL,
  `chunk_index` int(10) UNSIGNED NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `result_json` longtext NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `product_origins`
--

CREATE TABLE `product_origins` (
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `manufacturer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `brand_id` bigint(20) UNSIGNED DEFAULT NULL,
  `model` varchar(120) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `product_price_drafts`
--

CREATE TABLE `product_price_drafts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sku` varchar(50) DEFAULT NULL,
  `barcode` varchar(50) DEFAULT NULL,
  `product_name` varchar(120) NOT NULL,
  `price_unit` enum('CLP','UF') NOT NULL,
  `source_amount` decimal(15,4) NOT NULL,
  `source_basis` enum('gross','net') NOT NULL,
  `tax_treatment` enum('vat19','exempt','non_taxable') NOT NULL,
  `final_amount` decimal(17,6) NOT NULL,
  `uf_rate_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reference_date` date DEFAULT NULL,
  `reference_clp` bigint(20) UNSIGNED DEFAULT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `row_index` smallint(5) UNSIGNED NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `product_suppliers`
--

CREATE TABLE `product_suppliers` (
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `supplier_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `product_tax_versions`
--

CREATE TABLE `product_tax_versions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `treatment` enum('unknown','vat19','exempt','non_taxable') NOT NULL,
  `effective_on` date NOT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `qa_incidents`
--

CREATE TABLE `qa_incidents` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `module_code` varchar(40) NOT NULL,
  `title` varchar(160) NOT NULL,
  `priority` enum('low','medium','high','critical') NOT NULL,
  `description` text NOT NULL,
  `steps` text NOT NULL,
  `expected_result` text NOT NULL,
  `observed_result` text NOT NULL,
  `evidence_reference` varchar(250) DEFAULT NULL,
  `status` enum('open','in_progress','resolved','verified') NOT NULL DEFAULT 'open',
  `revision` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `qa_incident_events`
--

CREATE TABLE `qa_incident_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `incident_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `from_status` varchar(20) NOT NULL,
  `to_status` varchar(20) NOT NULL,
  `note` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `quotes`
--

CREATE TABLE `quotes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `customer_name` varchar(150) NOT NULL,
  `customer_contact` varchar(120) DEFAULT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `valid_until` date NOT NULL,
  `status` enum('draft','converted','sent','accepted','rejected','reserved','partial_closed','reservation_expired') NOT NULL DEFAULT 'draft',
  `converted_sale_id` bigint(20) UNSIGNED DEFAULT NULL,
  `total_clp` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `client_id` bigint(20) UNSIGNED DEFAULT NULL,
  `customer_rut` varchar(16) DEFAULT NULL,
  `customer_email` varchar(254) DEFAULT NULL,
  `revision` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Disparadores `quotes`
--
DELIMITER $$
CREATE TRIGGER `tito_uf_quote_require_sale_snapshot` BEFORE UPDATE ON `quotes` FOR EACH ROW BEGIN
 IF EXISTS(SELECT 1 FROM maderas7_ttrazabilidad.quote_commercial_versions v WHERE v.business_id=OLD.business_id AND v.quote_id=OLD.id) THEN
  IF NEW.status<>OLD.status AND (NEW.status IN ('reserved','partial_closed') OR (NEW.status='converted' AND NOT EXISTS(
   SELECT 1 FROM maderas7_ttrazabilidad.sale_commercial_snapshots v JOIN maderas7_ttrazabilidad.sales s ON s.id=v.sale_id AND s.business_id=v.business_id WHERE v.business_id=OLD.business_id AND v.quote_id=OLD.id AND v.sale_id=NEW.converted_sale_id AND v.total_clp=s.total_clp
  ))) THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Cotizacion comercial: requiere liquidacion registrada.';
  END IF;
  IF OLD.status='draft' AND NEW.status='draft' AND NEW.revision<>OLD.revision AND NOT EXISTS(
   SELECT 1 FROM maderas7_ttrazabilidad.quote_commercial_versions v WHERE v.business_id=OLD.business_id AND v.quote_id=OLD.id AND v.revision=NEW.revision
  ) THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Cotizacion comercial: requiere nueva version de precios.';
  END IF;
 END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `quote_advance_movements`
--

CREATE TABLE `quote_advance_movements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `quote_id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `kind` enum('receipt','refund') NOT NULL,
  `amount_clp` bigint(20) UNSIGNED NOT NULL,
  `method` enum('efectivo','transferencia','tarjeta','otro') NOT NULL,
  `reference` varchar(120) DEFAULT NULL,
  `reason` varchar(250) NOT NULL,
  `cash_session_id` bigint(20) UNSIGNED DEFAULT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `quote_advance_uf_snapshots`
--

CREATE TABLE `quote_advance_uf_snapshots` (
  `movement_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `quote_id` bigint(20) UNSIGNED NOT NULL,
  `quote_version_id` bigint(20) UNSIGNED NOT NULL,
  `movement_date` date NOT NULL,
  `uf_rate_id` bigint(20) UNSIGNED NOT NULL,
  `reference_date` date NOT NULL,
  `clp_per_uf` decimal(12,2) NOT NULL,
  `amount_uf` decimal(23,6) NOT NULL,
  `reverses_movement_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `quote_commercial_versions`
--

CREATE TABLE `quote_commercial_versions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `quote_id` bigint(20) UNSIGNED NOT NULL,
  `revision` int(10) UNSIGNED NOT NULL,
  `operation_unit` enum('CLP','UF') NOT NULL,
  `reference_date` date NOT NULL,
  `uf_rate_id` bigint(20) UNSIGNED NOT NULL,
  `clp_per_uf` decimal(12,2) NOT NULL,
  `total_clp` bigint(20) UNSIGNED NOT NULL,
  `total_uf` decimal(23,6) NOT NULL,
  `snapshot_json` longtext NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `quote_dispatches`
--

CREATE TABLE `quote_dispatches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `quote_id` bigint(20) UNSIGNED NOT NULL,
  `reservation_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `total_clp` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `quote_events`
--

CREATE TABLE `quote_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `quote_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `event_type` varchar(24) NOT NULL,
  `from_status` varchar(24) DEFAULT NULL,
  `to_status` varchar(24) NOT NULL,
  `note` varchar(500) DEFAULT NULL,
  `details_json` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `quote_followups`
--

CREATE TABLE `quote_followups` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `quote_id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `kind` enum('contact','task') NOT NULL,
  `channel` enum('phone','email','whatsapp','meeting','other') NOT NULL,
  `note` varchar(1000) NOT NULL,
  `due_on` date DEFAULT NULL,
  `assigned_to` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `status` enum('recorded','pending','done','cancelled') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `closed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `close_note` varchar(500) DEFAULT NULL,
  `close_request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `close_payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `quote_items`
--

CREATE TABLE `quote_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `quote_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_name_snapshot` varchar(120) NOT NULL,
  `sale_unit` enum('unidad','kg','litro') NOT NULL DEFAULT 'unidad',
  `quantity` decimal(14,3) NOT NULL,
  `list_price_clp` bigint(20) UNSIGNED NOT NULL,
  `unit_price_clp` bigint(20) UNSIGNED NOT NULL,
  `discount_reason` varchar(120) DEFAULT NULL,
  `subtotal_clp` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Disparadores `quote_items`
--
DELIMITER $$
CREATE TRIGGER `tito_uf_quote_require_snapshot` BEFORE INSERT ON `quote_items` FOR EACH ROW BEGIN
 IF COALESCE((SELECT price_unit FROM maderas7_ttrazabilidad.product_commercial_prices WHERE product_id=NEW.product_id ORDER BY id DESC LIMIT 1),'CLP')='UF'
 AND NOT EXISTS(SELECT 1 FROM maderas7_ttrazabilidad.quote_commercial_versions v WHERE v.quote_id=NEW.quote_id) THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Producto UF: requiere cotizacion comercial con snapshot.';
 END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `receipt_supplier_codes`
--

CREATE TABLE `receipt_supplier_codes` (
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `supplier_id` bigint(20) UNSIGNED NOT NULL,
  `code_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `code_value` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `receipt_supplier_snapshots`
--

CREATE TABLE `receipt_supplier_snapshots` (
  `receipt_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `supplier_id` bigint(20) UNSIGNED NOT NULL,
  `supplier_name` varchar(150) NOT NULL,
  `tax_country` varchar(2) NOT NULL,
  `tax_id` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `receipt_warehouse_snapshots`
--

CREATE TABLE `receipt_warehouse_snapshots` (
  `receipt_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_name` varchar(120) NOT NULL,
  `warehouse_code` varchar(80) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `receipt_xml_sources`
--

CREATE TABLE `receipt_xml_sources` (
  `receipt_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `issuer_rut` varchar(16) NOT NULL,
  `recipient_rut` varchar(16) NOT NULL,
  `document_type` smallint(5) UNSIGNED NOT NULL,
  `folio` varchar(12) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `issue_on` date NOT NULL,
  `xml_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `xml_bytes` mediumblob NOT NULL,
  `mapping_json` mediumtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `remote_discount_requests`
--

CREATE TABLE `remote_discount_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `cashier_id` bigint(20) UNSIGNED NOT NULL,
  `sale_request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `price_snapshot_json` text NOT NULL,
  `summary_json` text NOT NULL,
  `status` enum('pending','approved','rejected','cancelled','completed') NOT NULL DEFAULT 'pending',
  `decided_by` bigint(20) UNSIGNED DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `decision_note` varchar(250) DEFAULT NULL,
  `used_sale_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `replacement_coverage_events`
--

CREATE TABLE `replacement_coverage_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `exchange_id` bigint(20) UNSIGNED NOT NULL,
  `kind` enum('legal','satisfaction','manufacturer') NOT NULL,
  `action` enum('review','reported','confirmed','observed') NOT NULL,
  `decision` enum('pending','continues','specific','not_offered') NOT NULL,
  `starts_on` date DEFAULT NULL,
  `ends_on` date DEFAULT NULL,
  `terms` varchar(1000) NOT NULL,
  `manufacturer_name` varchar(150) DEFAULT NULL,
  `activation_status` enum('unknown','not_required','pending','reported','confirmed','observed') NOT NULL DEFAULT 'unknown',
  `notified_on` date DEFAULT NULL,
  `confirmed_on` date DEFAULT NULL,
  `event_on` date NOT NULL,
  `note` varchar(1000) NOT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sales`
--

CREATE TABLE `sales` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sold_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) NOT NULL,
  `payment_method` enum('efectivo','transferencia','tarjeta','otro') NOT NULL,
  `total_clp` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('completed','voided') NOT NULL DEFAULT 'completed',
  `voided_by` bigint(20) UNSIGNED DEFAULT NULL,
  `voided_at` datetime DEFAULT NULL,
  `void_reason` varchar(250) DEFAULT NULL,
  `warehouse_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cash_session_id` bigint(20) UNSIGNED DEFAULT NULL,
  `client_id` bigint(20) UNSIGNED DEFAULT NULL,
  `client_name_snapshot` varchar(150) DEFAULT NULL,
  `client_rut_snapshot` varchar(16) DEFAULT NULL,
  `customer_mode` varchar(20) DEFAULT NULL,
  `direct_payload_hash` char(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Disparadores `sales`
--
DELIMITER $$
CREATE TRIGGER `tito_prevent_void_after_return` BEFORE UPDATE ON `sales` FOR EACH ROW BEGIN
 IF NEW.status='voided' AND OLD.status<>'voided'
   AND EXISTS(SELECT 1 FROM customer_returns WHERE sale_id=OLD.id LIMIT 1)
 THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='No se puede anular una venta que ya tiene devoluciones registradas';
 END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tito_prevent_void_credit_sale_v2` BEFORE UPDATE ON `sales` FOR EACH ROW BEGIN
 IF NEW.status='voided' AND OLD.status<>'voided'
   AND EXISTS(SELECT 1 FROM credit_accounts WHERE sale_id=OLD.id AND status<>'voided' LIMIT 1)
 THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='La anulacion de credito requiere ajuste de cuenta por cobrar';
 END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sales_points`
--

CREATE TABLE `sales_points` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `name` varchar(120) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sales_point_events`
--

CREATE TABLE `sales_point_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `event_type` varchar(40) NOT NULL,
  `sales_point_id` bigint(20) UNSIGNED DEFAULT NULL,
  `terminal_id` bigint(20) UNSIGNED DEFAULT NULL,
  `details` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sales_point_terminals`
--

CREATE TABLE `sales_point_terminals` (
  `terminal_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sales_point_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sale_commercial_snapshots`
--

CREATE TABLE `sale_commercial_snapshots` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `quote_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quote_version_id` bigint(20) UNSIGNED DEFAULT NULL,
  `operation_unit` enum('CLP','UF') NOT NULL,
  `settlement_date` date NOT NULL,
  `uf_rate_id` bigint(20) UNSIGNED DEFAULT NULL,
  `clp_per_uf` decimal(12,2) DEFAULT NULL,
  `total_clp` bigint(20) UNSIGNED NOT NULL,
  `agreed_total_uf` decimal(23,6) NOT NULL,
  `snapshot_json` longtext NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sale_commission_snapshots`
--

CREATE TABLE `sale_commission_snapshots` (
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `seller_id` bigint(20) UNSIGNED NOT NULL,
  `seller_email` varchar(254) NOT NULL,
  `quote_id` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_version_id` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_bps` smallint(5) UNSIGNED DEFAULT NULL,
  `base_total_clp` bigint(20) UNSIGNED NOT NULL,
  `commission_clp` bigint(20) UNSIGNED DEFAULT NULL,
  `recorded_at` datetime NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sale_discount_approvals`
--

CREATE TABLE `sale_discount_approvals` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `cashier_id` bigint(20) UNSIGNED NOT NULL,
  `supervisor_id` bigint(20) UNSIGNED NOT NULL,
  `sale_request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `token_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `price_snapshot_json` text NOT NULL,
  `used_sale_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sale_items`
--

CREATE TABLE `sale_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_name_snapshot` varchar(120) DEFAULT NULL,
  `quantity` decimal(14,3) NOT NULL,
  `unit_price_clp` bigint(20) UNSIGNED NOT NULL,
  `list_price_clp` bigint(20) UNSIGNED DEFAULT NULL,
  `discount_reason` varchar(120) DEFAULT NULL,
  `subtotal_clp` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Disparadores `sale_items`
--
DELIMITER $$
CREATE TRIGGER `tito_uf_sale_require_commercial_snapshot` BEFORE INSERT ON `sale_items` FOR EACH ROW BEGIN
 IF COALESCE((SELECT price_unit FROM maderas7_ttrazabilidad.product_commercial_prices WHERE product_id=NEW.product_id ORDER BY id DESC LIMIT 1),'CLP')='UF'
 AND NOT EXISTS(
 SELECT 1 FROM maderas7_ttrazabilidad.sale_commercial_snapshots v
 JOIN maderas7_ttrazabilidad.sales s ON s.id=v.sale_id AND s.business_id=v.business_id
 WHERE v.sale_id=NEW.sale_id AND (
 (v.quote_id IS NULL AND v.quote_version_id IS NULL AND JSON_CONTAINS(v.snapshot_json,JSON_OBJECT('product_id',CAST(NEW.product_id AS UNSIGNED)), '$.lines')=1)
 OR EXISTS(SELECT 1 FROM maderas7_ttrazabilidad.quote_items i WHERE i.quote_id=v.quote_id AND i.product_id=NEW.product_id)
 )) THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Producto UF: requiere snapshot comercial de venta.';
 END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sale_payment_lines`
--

CREATE TABLE `sale_payment_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `line_number` smallint(5) UNSIGNED NOT NULL,
  `method` varchar(24) NOT NULL,
  `amount_clp` bigint(20) UNSIGNED NOT NULL,
  `reference` varchar(120) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sale_point_snapshots`
--

CREATE TABLE `sale_point_snapshots` (
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sales_point_id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `terminal_id` bigint(20) UNSIGNED NOT NULL,
  `point_code` varchar(30) NOT NULL,
  `point_name` varchar(120) NOT NULL,
  `branch_name` varchar(120) NOT NULL,
  `dispatch_warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sale_refund_lines`
--

CREATE TABLE `sale_refund_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `return_id` bigint(20) UNSIGNED NOT NULL,
  `payment_line_id` bigint(20) UNSIGNED NOT NULL,
  `amount_clp` bigint(20) UNSIGNED NOT NULL,
  `reference` varchar(120) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sale_warranty_coverages`
--

CREATE TABLE `sale_warranty_coverages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `sale_item_id` bigint(20) UNSIGNED NOT NULL,
  `unit_id` bigint(20) UNSIGNED DEFAULT NULL,
  `unit_key` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `client_id` bigint(20) UNSIGNED DEFAULT NULL,
  `kind` enum('legal','satisfaction','manufacturer') NOT NULL,
  `policy_id` bigint(20) UNSIGNED DEFAULT NULL,
  `offered` tinyint(3) UNSIGNED DEFAULT NULL,
  `duration_value` smallint(5) UNSIGNED DEFAULT NULL,
  `duration_unit` enum('days','months','years') DEFAULT NULL,
  `start_event` enum('sale','receipt','installation') NOT NULL,
  `starts_on` date DEFAULT NULL,
  `ends_on` date DEFAULT NULL,
  `terms` varchar(1000) NOT NULL,
  `manufacturer_name` varchar(150) DEFAULT NULL,
  `activation_status` enum('unknown','not_required','pending','reported','confirmed','observed') NOT NULL DEFAULT 'unknown',
  `notified_on` date DEFAULT NULL,
  `confirmed_on` date DEFAULT NULL,
  `revision` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `legal_review_until` date DEFAULT NULL,
  `legacy_warranty_id` bigint(20) UNSIGNED DEFAULT NULL,
  `advance_dispatch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `advance_dispatch_key` bigint(20) UNSIGNED GENERATED ALWAYS AS (coalesce(`advance_dispatch_id`,0)) STORED,
  `covered_quantity` decimal(14,3) DEFAULT NULL,
  `delivered_on` date DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `seller_commission_history`
--

CREATE TABLE `seller_commission_history` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `seller_id` bigint(20) UNSIGNED NOT NULL,
  `previous_bps` smallint(5) UNSIGNED DEFAULT NULL,
  `new_bps` smallint(5) UNSIGNED NOT NULL,
  `changed_by` bigint(20) UNSIGNED NOT NULL,
  `actor_email` varchar(254) NOT NULL,
  `reason` varchar(250) NOT NULL,
  `changed_at` datetime NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `serial_opening_batches`
--

CREATE TABLE `serial_opening_batches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_name` varchar(150) NOT NULL,
  `counted_on` date NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `unit_cost_clp` bigint(20) UNSIGNED DEFAULT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `note` varchar(1000) NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `serial_product_controls`
--

CREATE TABLE `serial_product_controls` (
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `enabled_by` bigint(20) UNSIGNED NOT NULL,
  `enabled_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `serial_reservations`
--

CREATE TABLE `serial_reservations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `client_name` varchar(150) NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) NOT NULL,
  `payload_hash` char(64) NOT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'pending',
  `note` varchar(250) NOT NULL DEFAULT '',
  `sale_id` bigint(20) UNSIGNED DEFAULT NULL,
  `closed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `cancel_reason` varchar(250) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `quote_id` bigint(20) UNSIGNED DEFAULT NULL,
  `expires_on` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `serial_reservation_items`
--

CREATE TABLE `serial_reservation_items` (
  `reservation_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` decimal(14,3) UNSIGNED NOT NULL,
  `dispatched_quantity` decimal(14,3) UNSIGNED NOT NULL DEFAULT 0.000
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `serial_sale_reversals`
--

CREATE TABLE `serial_sale_reversals` (
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `return_id` bigint(20) UNSIGNED DEFAULT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `reversal_kind` varchar(24) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `credit_adjustment_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `serial_sale_snapshots`
--

CREATE TABLE `serial_sale_snapshots` (
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `client_name` varchar(150) NOT NULL,
  `payload_hash` char(64) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `serial_sale_units`
--

CREATE TABLE `serial_sale_units` (
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `sale_item_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `unit_price_clp` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `serial_units`
--

CREATE TABLE `serial_units` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `serial_number` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `receipt_id` bigint(20) UNSIGNED DEFAULT NULL,
  `supplier_id` bigint(20) UNSIGNED DEFAULT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `unit_cost_clp` bigint(20) UNSIGNED DEFAULT NULL,
  `received_at` date NOT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'in_stock',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `opening_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `serial_unit_events`
--

CREATE TABLE `serial_unit_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `event_type` varchar(40) NOT NULL,
  `details` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `service_cases`
--

CREATE TABLE `service_cases` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `warranty_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('received','diagnosis','repair','ready','closed') NOT NULL DEFAULT 'received',
  `custody` enum('customer','service','manufacturer') NOT NULL,
  `problem` varchar(1000) NOT NULL,
  `revision` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `closed_at` datetime DEFAULT NULL,
  `prior_repair_id` bigint(20) UNSIGNED DEFAULT NULL,
  `closure_outcome` enum('repaired','not_repaired','replaced') DEFAULT NULL,
  `physical_unit_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `service_case_events`
--

CREATE TABLE `service_case_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `case_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `from_status` varchar(24) DEFAULT NULL,
  `to_status` varchar(24) NOT NULL,
  `custody` enum('customer','service','manufacturer') NOT NULL,
  `note` varchar(1000) NOT NULL,
  `evidence_reference` varchar(250) DEFAULT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `service_repair_warranties`
--

CREATE TABLE `service_repair_warranties` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `case_id` bigint(20) UNSIGNED NOT NULL,
  `provider_kind` enum('internal','external','manufacturer') NOT NULL,
  `provider_name` varchar(150) NOT NULL,
  `technician_name` varchar(150) NOT NULL,
  `work_description` varchar(1000) NOT NULL,
  `components` varchar(1000) NOT NULL,
  `billing_kind` enum('warranty','paid','other') NOT NULL,
  `completed_on` date NOT NULL,
  `delivered_on` date NOT NULL,
  `commercial_duration` smallint(5) UNSIGNED DEFAULT NULL,
  `commercial_unit` enum('days','months','years') DEFAULT NULL,
  `commercial_ends_on` date DEFAULT NULL,
  `legal_review_basis` enum('completion','delivery') DEFAULT NULL,
  `legal_review_until` date DEFAULT NULL,
  `legal_review_note` varchar(1000) DEFAULT NULL,
  `terms` varchar(1000) NOT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sessions`
--

CREATE TABLE `sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `token_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED DEFAULT NULL,
  `changed_by` bigint(20) UNSIGNED NOT NULL,
  `movement_type` enum('initial','sale','adjustment','import','reversal','receipt') NOT NULL,
  `delta_qty` decimal(14,3) NOT NULL,
  `balance_after` decimal(14,3) NOT NULL,
  `reason` varchar(250) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `suppliers`
--

CREATE TABLE `suppliers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `tax_id` varchar(50) DEFAULT NULL,
  `tax_country` varchar(2) NOT NULL DEFAULT 'CL',
  `contact_name` varchar(120) NOT NULL DEFAULT '',
  `email` varchar(160) NOT NULL DEFAULT '',
  `phone` varchar(40) NOT NULL DEFAULT '',
  `address` varchar(200) NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `supplier_contacts`
--

CREATE TABLE `supplier_contacts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `supplier_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `role_label` varchar(100) NOT NULL DEFAULT '',
  `email` varchar(160) NOT NULL DEFAULT '',
  `phone` varchar(40) NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `revision` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `request_id` char(36) NOT NULL,
  `payload_hash` char(64) NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `updated_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `unit_warranties`
--

CREATE TABLE `unit_warranties` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `manufacturer_name` varchar(150) NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date NOT NULL,
  `terms` varchar(1000) NOT NULL,
  `evidence_reference` varchar(250) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','cashier') NOT NULL DEFAULT 'admin',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sales_warehouse_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `warehouses`
--

CREATE TABLE `warehouses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `name` varchar(120) NOT NULL,
  `is_sales_location` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `warehouse_adjustments`
--

CREATE TABLE `warehouse_adjustments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_code` varchar(30) NOT NULL,
  `delta_qty` decimal(14,3) NOT NULL,
  `qty_before` decimal(14,3) NOT NULL,
  `qty_after` decimal(14,3) NOT NULL,
  `total_before` decimal(14,3) NOT NULL,
  `total_after` decimal(14,3) NOT NULL,
  `reason` varchar(250) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `warehouse_stocks`
--

CREATE TABLE `warehouse_stocks` (
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `qty` decimal(14,3) NOT NULL DEFAULT 0.000
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `warehouse_transfers`
--

CREATE TABLE `warehouse_transfers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `source_warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `target_warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `note` varchar(250) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `warehouse_transfer_items`
--

CREATE TABLE `warehouse_transfer_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `transfer_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` decimal(14,3) NOT NULL,
  `source_before` decimal(14,3) NOT NULL,
  `source_after` decimal(14,3) NOT NULL,
  `target_before` decimal(14,3) NOT NULL,
  `target_after` decimal(14,3) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `warranty_coverage_events`
--

CREATE TABLE `warranty_coverage_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `coverage_id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `kind` enum('base_date','reported','confirmed','observed','note','policy','legal_review','suspend','resume') NOT NULL,
  `note` varchar(1000) NOT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `event_on` date NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `details_json` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `warranty_free_exchanges`
--

CREATE TABLE `warranty_free_exchanges` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `root_unit_id` bigint(20) UNSIGNED NOT NULL,
  `returned_unit_id` bigint(20) UNSIGNED NOT NULL,
  `replacement_unit_id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `case_id` bigint(20) UNSIGNED DEFAULT NULL,
  `delivered_on` date NOT NULL,
  `reason` varchar(1000) NOT NULL,
  `coverage_review` varchar(1000) NOT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `warranty_hold_events`
--

CREATE TABLE `warranty_hold_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `unit_id` bigint(20) UNSIGNED NOT NULL,
  `hold_event_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED NOT NULL,
  `action` enum('review','send_manufacturer','receive_manufacturer','restock','retire') NOT NULL,
  `from_status` varchar(24) NOT NULL,
  `to_status` varchar(24) NOT NULL,
  `recipient` varchar(150) DEFAULT NULL,
  `note` varchar(1000) NOT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `warranty_policies`
--

CREATE TABLE `warranty_policies` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED DEFAULT NULL,
  `kind` enum('satisfaction','manufacturer') NOT NULL,
  `offered` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `duration_value` smallint(5) UNSIGNED DEFAULT NULL,
  `duration_unit` enum('days','months','years') DEFAULT NULL,
  `start_event` enum('sale','receipt','installation') NOT NULL,
  `requires_notification` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `terms` varchar(1000) NOT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `warranty_replacements`
--

CREATE TABLE `warranty_replacements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `original_sale_id` bigint(20) UNSIGNED NOT NULL,
  `original_unit_id` bigint(20) UNSIGNED NOT NULL,
  `replacement_sale_id` bigint(20) UNSIGNED NOT NULL,
  `replacement_unit_id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `case_id` bigint(20) UNSIGNED DEFAULT NULL,
  `delivered_on` date NOT NULL,
  `reason` varchar(1000) NOT NULL,
  `coverage_review` varchar(1000) NOT NULL,
  `evidence_reference` varchar(250) NOT NULL,
  `actor_id` bigint(20) UNSIGNED NOT NULL,
  `request_id` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `warranty_suspensions`
--

CREATE TABLE `warranty_suspensions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_id` bigint(20) UNSIGNED NOT NULL,
  `coverage_id` bigint(20) UNSIGNED NOT NULL,
  `starts_on` date NOT NULL,
  `resumed_on` date DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `resumed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `access_roles`
--
ALTER TABLE `access_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_access_role_name` (`business_id`,`name`),
  ADD UNIQUE KEY `uq_access_role_tenant` (`business_id`,`id`);

--
-- Indices de la tabla `access_role_events`
--
ALTER TABLE `access_role_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_access_events` (`business_id`,`id`);

--
-- Indices de la tabla `access_role_permissions`
--
ALTER TABLE `access_role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_code`),
  ADD KEY `idx_access_permissions_tenant` (`business_id`,`role_id`);

--
-- Indices de la tabla `access_user_branches`
--
ALTER TABLE `access_user_branches`
  ADD PRIMARY KEY (`user_id`,`branch_id`),
  ADD KEY `idx_access_branch_tenant` (`business_id`,`branch_id`),
  ADD KEY `idx_access_branch_scope` (`user_id`,`business_id`);

--
-- Indices de la tabla `access_user_branch_scopes`
--
ALTER TABLE `access_user_branch_scopes`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `uq_access_scope_tenant` (`user_id`,`business_id`),
  ADD KEY `fk_access_scope_business` (`business_id`);

--
-- Indices de la tabla `access_user_roles`
--
ALTER TABLE `access_user_roles`
  ADD PRIMARY KEY (`user_id`),
  ADD KEY `idx_access_assignment_role` (`business_id`,`role_id`);

--
-- Indices de la tabla `advance_dispatches`
--
ALTER TABLE `advance_dispatches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_adv_dispatch_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_adv_dispatch_tenant` (`business_id`,`id`),
  ADD UNIQUE KEY `uq_adv104_dispatch_scope` (`business_id`,`sale_id`,`id`),
  ADD UNIQUE KEY `uq_adv_guide_request` (`business_id`,`guide_request_id`),
  ADD KEY `ix_adv_dispatch_reservation` (`business_id`,`reservation_id`,`id`),
  ADD KEY `ix_adv_dispatch_sale` (`business_id`,`sale_id`,`id`),
  ADD KEY `reservation_id` (`reservation_id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `warehouse_id` (`warehouse_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `test_invoice_attempt_id` (`test_invoice_attempt_id`);

--
-- Indices de la tabla `advance_dispatch_items`
--
ALTER TABLE `advance_dispatch_items`
  ADD PRIMARY KEY (`dispatch_id`,`product_id`),
  ADD UNIQUE KEY `uq_adv_dispatch_line_tenant` (`business_id`,`dispatch_id`,`product_id`),
  ADD UNIQUE KEY `uq_adv_dispatch_movement` (`stock_movement_id`),
  ADD UNIQUE KEY `uq_adv104_dispatch_item_scope` (`business_id`,`dispatch_id`,`product_id`,`sale_item_id`),
  ADD KEY `sale_item_id` (`sale_item_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indices de la tabla `advance_dispatch_units`
--
ALTER TABLE `advance_dispatch_units`
  ADD PRIMARY KEY (`dispatch_id`,`unit_id`),
  ADD UNIQUE KEY `uq_adv104_dispatch_unit_scope` (`business_id`,`dispatch_id`,`product_id`,`unit_id`),
  ADD KEY `unit_id` (`unit_id`);

--
-- Indices de la tabla `advance_reversal_executions`
--
ALTER TABLE `advance_reversal_executions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_adv_exec_plan` (`plan_id`),
  ADD UNIQUE KEY `uq_adv_exec_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_adv_exec_scope` (`business_id`,`id`,`sale_id`),
  ADD KEY `fk_adv_exec_sale` (`business_id`,`sale_id`),
  ADD KEY `fk_adv_exec_plan` (`business_id`,`plan_id`,`sale_id`),
  ADD KEY `fk_adv_exec_actor` (`business_id`,`executed_by`);

--
-- Indices de la tabla `advance_reversal_execution_items`
--
ALTER TABLE `advance_reversal_execution_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_adv_exec_line` (`execution_id`,`sale_item_id`,`dispatch_key`),
  ADD UNIQUE KEY `uq_adv_exec_movement` (`stock_movement_id`),
  ADD UNIQUE KEY `uq_adv_exec_item_scope` (`business_id`,`id`,`dispatch_id`,`product_id`),
  ADD KEY `ix_adv_exec_sale_item` (`business_id`,`sale_item_id`),
  ADD KEY `fk_adv_exec_item_header` (`business_id`,`execution_id`,`sale_id`),
  ADD KEY `fk_adv_exec_item_sale` (`sale_id`,`sale_item_id`,`product_id`),
  ADD KEY `fk_adv_exec_item_dispatch` (`business_id`,`sale_id`,`dispatch_id`),
  ADD KEY `fk_adv_exec_dispatch_line` (`business_id`,`dispatch_id`,`product_id`,`sale_item_id`),
  ADD KEY `fk_adv_exec_stock_move` (`business_id`,`sale_id`,`product_id`,`stock_movement_id`);

--
-- Indices de la tabla `advance_reversal_execution_units`
--
ALTER TABLE `advance_reversal_execution_units`
  ADD PRIMARY KEY (`execution_item_id`,`unit_id`),
  ADD UNIQUE KEY `uq_adv_exec_returned_unit` (`dispatch_id`,`unit_id`),
  ADD KEY `fk_adv_exec_unit_item` (`business_id`,`execution_item_id`,`dispatch_id`,`product_id`),
  ADD KEY `fk_adv_exec_unit_dispatch` (`business_id`,`dispatch_id`,`product_id`,`unit_id`);

--
-- Indices de la tabla `advance_reversal_plans`
--
ALTER TABLE `advance_reversal_plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_adv_reversal_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_adv104_plan_scope` (`business_id`,`id`,`sale_id`),
  ADD KEY `ix_adv_reversal_sale` (`business_id`,`sale_id`,`id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `reservation_id` (`reservation_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indices de la tabla `advance_warranty_terms`
--
ALTER TABLE `advance_warranty_terms`
  ADD PRIMARY KEY (`business_id`,`sale_item_id`,`kind`),
  ADD KEY `ix_adv_terms_sale` (`business_id`,`sale_id`,`sale_item_id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `sale_item_id` (`sale_item_id`),
  ADD KEY `policy_id` (`policy_id`);

--
-- Indices de la tabla `bank_card_settlements`
--
ALTER TABLE `bank_card_settlements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_card_settlement_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_card_settlement_entry` (`business_id`,`bank_entry_id`,`active_slot`),
  ADD UNIQUE KEY `uq_card_settlement_reverse` (`business_id`,`reverse_request_id`),
  ADD KEY `idx_card_settlement_period` (`business_id`,`period_month`,`id`),
  ADD KEY `bank_entry_id` (`bank_entry_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `reversed_by` (`reversed_by`);

--
-- Indices de la tabla `bank_card_settlement_lines`
--
ALTER TABLE `bank_card_settlement_lines`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_card_settlement_line` (`settlement_id`,`source_kind`,`source_id`),
  ADD UNIQUE KEY `uq_card_settlement_source` (`business_id`,`source_kind`,`source_id`,`active_slot`);

--
-- Indices de la tabla `bank_reconciliation_matches`
--
ALTER TABLE `bank_reconciliation_matches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bank_match_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_bank_match_source` (`business_id`,`source_kind`,`source_id`,`active_slot`),
  ADD UNIQUE KEY `uq_bank_match_entry` (`business_id`,`bank_entry_id`,`active_slot`),
  ADD UNIQUE KEY `uq_bank_match_reverse` (`business_id`,`reverse_request_id`),
  ADD KEY `bank_entry_id` (`bank_entry_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `reversed_by` (`reversed_by`);

--
-- Indices de la tabla `bank_statement_entries`
--
ALTER TABLE `bank_statement_entries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bank_entry_reference` (`business_id`,`account_label`,`bank_reference`),
  ADD UNIQUE KEY `uq_bank_entry_request` (`business_id`,`request_id`),
  ADD KEY `idx_bank_entry_date` (`business_id`,`booked_on`),
  ADD KEY `created_by` (`created_by`);

--
-- Indices de la tabla `bank_transfer_allocations`
--
ALTER TABLE `bank_transfer_allocations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_transfer_payment` (`payment_id`),
  ADD UNIQUE KEY `uq_transfer_allocation_reverse` (`business_id`,`reverse_request_id`),
  ADD KEY `reversed_by` (`reversed_by`),
  ADD KEY `idx_transfer_allocations` (`business_id`,`transfer_id`,`id`),
  ADD KEY `transfer_id` (`transfer_id`),
  ADD KEY `batch_id` (`batch_id`),
  ADD KEY `account_id` (`account_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indices de la tabla `bank_transfer_batches`
--
ALTER TABLE `bank_transfer_batches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_transfer_batch_request` (`business_id`,`request_id`),
  ADD KEY `idx_transfer_batch_receipt` (`business_id`,`transfer_id`,`id`),
  ADD KEY `transfer_id` (`transfer_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indices de la tabla `bank_transfer_receipts`
--
ALTER TABLE `bank_transfer_receipts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_transfer_bank_entry` (`bank_entry_id`),
  ADD UNIQUE KEY `uq_transfer_bank_reference` (`business_id`,`bank_reference`),
  ADD UNIQUE KEY `uq_transfer_receipt_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_transfer_cancel_request` (`business_id`,`cancellation_request_id`),
  ADD KEY `idx_transfer_client` (`business_id`,`client_id`,`id`),
  ADD KEY `cancelled_by` (`cancelled_by`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indices de la tabla `bank_transfer_sale_references`
--
ALTER TABLE `bank_transfer_sale_references`
  ADD PRIMARY KEY (`sale_id`),
  ADD UNIQUE KEY `uq_direct_transfer_ref` (`business_id`,`bank_reference`),
  ADD KEY `created_by` (`created_by`);

--
-- Indices de la tabla `branches`
--
ALTER TABLE `branches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_org_branch_code` (`business_id`,`code`),
  ADD UNIQUE KEY `uq_org_branch_tenant` (`business_id`,`id`);

--
-- Indices de la tabla `branch_warehouses`
--
ALTER TABLE `branch_warehouses`
  ADD PRIMARY KEY (`warehouse_id`),
  ADD KEY `idx_org_branch_warehouse` (`business_id`,`branch_id`);

--
-- Indices de la tabla `brands`
--
ALTER TABLE `brands`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_brand_name` (`business_id`,`name`),
  ADD UNIQUE KEY `uq_brand_tenant` (`business_id`,`id`),
  ADD KEY `idx_brand_manufacturer` (`business_id`,`manufacturer_id`);

--
-- Indices de la tabla `businesses`
--
ALTER TABLE `businesses`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `business_access_events`
--
ALTER TABLE `business_access_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_access_event_business` (`business_id`,`id`);

--
-- Indices de la tabla `business_access_state`
--
ALTER TABLE `business_access_state`
  ADD PRIMARY KEY (`business_id`);

--
-- Indices de la tabla `business_currency_settings`
--
ALTER TABLE `business_currency_settings`
  ADD PRIMARY KEY (`business_id`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indices de la tabla `business_profiles`
--
ALTER TABLE `business_profiles`
  ADD PRIMARY KEY (`business_id`);

--
-- Indices de la tabla `business_uf_rates`
--
ALTER TABLE `business_uf_rates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_uf_rate` (`business_id`,`rate_on`,`id`),
  ADD KEY `recorded_by` (`recorded_by`);

--
-- Indices de la tabla `cash_drawers`
--
ALTER TABLE `cash_drawers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_cash_drawer_code` (`business_id`,`warehouse_id`,`code`),
  ADD UNIQUE KEY `uq_cash_drawer_identity` (`business_id`,`id`,`warehouse_id`),
  ADD KEY `fk_cash_drawer_warehouse` (`warehouse_id`),
  ADD KEY `fk_cash_drawer_user` (`created_by`),
  ADD KEY `fk_cash_drawer_assigned` (`assigned_cashier_id`);

--
-- Indices de la tabla `cash_drawer_fund_history`
--
ALTER TABLE `cash_drawer_fund_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_fund_history_drawer` (`business_id`,`drawer_id`,`id`),
  ADD KEY `fk_fund_history_drawer` (`drawer_id`),
  ADD KEY `fk_fund_history_actor` (`changed_by`);

--
-- Indices de la tabla `cash_movements`
--
ALTER TABLE `cash_movements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_cash_movement_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_cash_movement_source_sale` (`source_sale_id`),
  ADD UNIQUE KEY `uq_cash_movement_source_payment` (`source_credit_payment_id`),
  ADD UNIQUE KEY `uq_cash_movement_source_return` (`source_customer_return_id`),
  ADD UNIQUE KEY `uq_cash_movement_source_credit_refund` (`source_credit_refund_id`),
  ADD UNIQUE KEY `uq_cash_quote_advance` (`source_quote_advance_id`),
  ADD KEY `idx_cash_movement_session` (`cash_session_id`,`id`),
  ADD KEY `fk_cash_movement_session` (`business_id`,`cash_session_id`),
  ADD KEY `fk_cash_movement_actor` (`actor_id`);

--
-- Indices de la tabla `cash_policy`
--
ALTER TABLE `cash_policy`
  ADD PRIMARY KEY (`business_id`),
  ADD KEY `fk_cash_policy_user` (`updated_by`);

--
-- Indices de la tabla `cash_sessions`
--
ALTER TABLE `cash_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_cash_open_request` (`business_id`,`open_request_id`),
  ADD UNIQUE KEY `uq_cash_session_business` (`business_id`,`id`),
  ADD UNIQUE KEY `uq_cash_one_drawer` (`business_id`,`active_drawer_id`),
  ADD UNIQUE KEY `uq_cash_one_cashier` (`business_id`,`active_cashier_id`),
  ADD KEY `idx_cash_session_branch` (`business_id`,`warehouse_id`,`status`),
  ADD KEY `fk_cash_session_drawer` (`business_id`,`drawer_id`,`warehouse_id`),
  ADD KEY `fk_cash_session_cashier` (`cashier_id`);

--
-- Indices de la tabla `client_import_batches`
--
ALTER TABLE `client_import_batches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_client_import_request` (`business_id`,`request_id`),
  ADD KEY `idx_client_import_history` (`business_id`,`id`),
  ADD KEY `fk_client_import_actor` (`actor_id`);

--
-- Indices de la tabla `credit_accounts`
--
ALTER TABLE `credit_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_credit_account_sale` (`sale_id`),
  ADD UNIQUE KEY `uq_credit_account_request` (`business_id`,`request_id`),
  ADD KEY `idx_credit_account_client` (`business_id`,`client_id`,`id`),
  ADD KEY `fk_credit_account_client` (`client_id`),
  ADD KEY `fk_credit_account_author` (`created_by`);

--
-- Indices de la tabla `credit_adjustments`
--
ALTER TABLE `credit_adjustments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_credit_adjustment_request` (`business_id`,`request_id`),
  ADD KEY `idx_credit_adjustments_account` (`account_id`,`id`),
  ADD KEY `fk_credit_adj_creator` (`created_by`);

--
-- Indices de la tabla `credit_adjustment_items`
--
ALTER TABLE `credit_adjustment_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_credit_adjustment_line` (`adjustment_id`,`sale_item_id`),
  ADD KEY `idx_credit_adjustment_sale_item` (`sale_item_id`),
  ADD KEY `fk_credit_adj_items_product` (`product_id`);

--
-- Indices de la tabla `credit_cheques`
--
ALTER TABLE `credit_cheques`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_cheque_identity` (`business_id`,`client_id`,`bank_name`,`cheque_number`),
  ADD KEY `idx_cheque_due` (`business_id`,`status`,`expected_collection_on`),
  ADD KEY `idx_cheque_account` (`business_id`,`account_id`,`status`),
  ADD KEY `account_id` (`account_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indices de la tabla `credit_cheque_collections`
--
ALTER TABLE `credit_cheque_collections`
  ADD PRIMARY KEY (`cheque_id`),
  ADD UNIQUE KEY `uq_cheque_collection_payment` (`payment_id`),
  ADD KEY `idx_cheque_collection_account` (`business_id`,`account_id`),
  ADD KEY `account_id` (`account_id`),
  ADD KEY `collected_by` (`collected_by`);

--
-- Indices de la tabla `credit_cheque_events`
--
ALTER TABLE `credit_cheque_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_cheque_event_request` (`business_id`,`request_id`),
  ADD KEY `idx_cheque_event_history` (`business_id`,`cheque_id`,`id`),
  ADD KEY `cheque_id` (`cheque_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `credit_initial_payment_lines`
--
ALTER TABLE `credit_initial_payment_lines`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `uq_credit_initial_line` (`business_id`,`account_id`,`line_number`),
  ADD KEY `account_id` (`account_id`);

--
-- Indices de la tabla `credit_installment_plans`
--
ALTER TABLE `credit_installment_plans`
  ADD PRIMARY KEY (`account_id`),
  ADD UNIQUE KEY `uq_credit_plan_initial_payment` (`initial_payment_id`),
  ADD KEY `idx_credit_plan_business` (`business_id`,`account_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indices de la tabla `credit_payments`
--
ALTER TABLE `credit_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_credit_payment_request` (`business_id`,`request_id`),
  ADD KEY `idx_credit_payments_account` (`account_id`,`id`),
  ADD KEY `fk_credit_payments_author` (`created_by`),
  ADD KEY `idx_credit_payment_cash_session` (`business_id`,`cash_session_id`),
  ADD KEY `idx_credit_payment_advance` (`business_id`,`advance_quote_id`),
  ADD KEY `fk_credit_payment_advance` (`advance_quote_id`);

--
-- Indices de la tabla `credit_refunds`
--
ALTER TABLE `credit_refunds`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_credit_refund_request` (`business_id`,`request_id`),
  ADD KEY `idx_credit_refunds_account` (`account_id`,`id`),
  ADD KEY `fk_credit_refund_author` (`created_by`),
  ADD KEY `idx_credit_refund_cash_session` (`business_id`,`cash_session_id`);

--
-- Indices de la tabla `credit_refund_payment_links`
--
ALTER TABLE `credit_refund_payment_links`
  ADD PRIMARY KEY (`refund_id`),
  ADD KEY `idx_credit_refund_payment` (`business_id`,`account_id`,`payment_id`),
  ADD KEY `account_id` (`account_id`),
  ADD KEY `payment_id` (`payment_id`);

--
-- Indices de la tabla `credit_sale_approvals`
--
ALTER TABLE `credit_sale_approvals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_credit_approval_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_credit_approval_sale` (`used_sale_id`),
  ADD KEY `idx_credit_approval_queue` (`business_id`,`status`,`expires_at`,`id`),
  ADD KEY `cashier_id` (`cashier_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `decided_by` (`decided_by`);

--
-- Indices de la tabla `credit_uf_accounts`
--
ALTER TABLE `credit_uf_accounts`
  ADD PRIMARY KEY (`account_id`),
  ADD UNIQUE KEY `uq_credit_uf_sale_snapshot` (`sale_snapshot_id`),
  ADD KEY `idx_credit_uf_business` (`business_id`,`origin_date`),
  ADD KEY `origin_uf_rate_id` (`origin_uf_rate_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indices de la tabla `credit_uf_payment_snapshots`
--
ALTER TABLE `credit_uf_payment_snapshots`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `idx_credit_uf_payment_account` (`business_id`,`account_id`,`paid_on`,`payment_id`),
  ADD KEY `account_id` (`account_id`),
  ADD KEY `uf_rate_id` (`uf_rate_id`);

--
-- Indices de la tabla `customer_returns`
--
ALTER TABLE `customer_returns`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_customer_return_request` (`business_id`,`request_id`),
  ADD KEY `idx_customer_returns_business` (`business_id`,`id`),
  ADD KEY `idx_customer_returns_sale` (`sale_id`,`id`),
  ADD KEY `fk_customer_returns_author` (`created_by`),
  ADD KEY `fk_customer_returns_refunder` (`refunded_by`),
  ADD KEY `idx_customer_return_cash_session` (`business_id`,`refund_cash_session_id`);

--
-- Indices de la tabla `customer_return_assessments`
--
ALTER TABLE `customer_return_assessments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_assessment_request` (`business_id`,`request_id`),
  ADD KEY `idx_assessment_sale` (`business_id`,`sale_id`,`id`),
  ADD KEY `idx_assessment_history` (`business_id`,`id`);

--
-- Indices de la tabla `customer_return_items`
--
ALTER TABLE `customer_return_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_customer_return_line` (`return_id`,`sale_item_id`),
  ADD KEY `idx_customer_returns_item` (`sale_item_id`),
  ADD KEY `fk_customer_return_items_product` (`product_id`);

--
-- Indices de la tabla `discount_authorization_failures`
--
ALTER TABLE `discount_authorization_failures`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_daf_recent` (`business_id`,`cashier_id`,`attempted_at`),
  ADD KEY `fk_daf_cashier` (`cashier_id`);

--
-- Indices de la tabla `dte_attempt_reviews`
--
ALTER TABLE `dte_attempt_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_attempt_review_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_attempt_review_approval` (`business_id`,`review_of_id`),
  ADD KEY `idx_attempt_review` (`business_id`,`attempt_kind`,`attempt_id`,`id`),
  ADD KEY `review_of_id` (`review_of_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_card_sale_evidence`
--
ALTER TABLE `dte_card_sale_evidence`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_dte_card_sale` (`business_id`,`sale_id`),
  ADD UNIQUE KEY `uq_dte_card_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_dte_card_operation` (`business_id`,`terminal_alias`,`paid_on`,`operation_reference`),
  ADD UNIQUE KEY `uq_dte_external_folio` (`business_id`,`document_type`,`external_folio`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `policy_id` (`policy_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_commercial_attempts`
--
ALTER TABLE `dte_commercial_attempts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_commercial_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_commercial_idempotency` (`idempotency_key`),
  ADD UNIQUE KEY `uq_commercial_folio` (`issuer_rut`,`document_type`,`folio`),
  ADD UNIQUE KEY `uq_commercial_retry` (`retry_id`),
  ADD UNIQUE KEY `uq_commercial_previous` (`previous_attempt_id`),
  ADD UNIQUE KEY `uq_commercial_active_sale_id` (`business_id`,`sale_id`,`active_slot`),
  ADD UNIQUE KEY `uq_commercial_active_draft_id` (`business_id`,`draft_id`,`active_slot`),
  ADD KEY `idx_commercial_history` (`business_id`,`id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `draft_id` (`draft_id`),
  ADD KEY `review_id` (`review_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_commercial_mail`
--
ALTER TABLE `dte_commercial_mail`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_commercial_mail_dte` (`business_id`,`issuer_rut`,`document_type`,`folio`),
  ADD UNIQUE KEY `uq_commercial_mail_request` (`business_id`,`request_id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_commercial_queries`
--
ALTER TABLE `dte_commercial_queries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_commercial_query_history` (`business_id`,`attempt_id`,`id`),
  ADD KEY `attempt_id` (`attempt_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_commercial_reconciliations`
--
ALTER TABLE `dte_commercial_reconciliations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_reconciled_attempt` (`business_id`,`attempt_id`),
  ADD UNIQUE KEY `uq_reconciled_original` (`business_id`,`original_id`),
  ADD KEY `attempt_id` (`attempt_id`),
  ADD KEY `original_id` (`original_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_config_versions`
--
ALTER TABLE `dte_config_versions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_dte_config_request` (`business_id`,`request_id`),
  ADD KEY `idx_dte_config_latest` (`business_id`,`id`),
  ADD KEY `fk_dte_config_actor` (`actor_id`);

--
-- Indices de la tabla `dte_credit_note_discards`
--
ALTER TABLE `dte_credit_note_discards`
  ADD PRIMARY KEY (`draft_id`),
  ADD UNIQUE KEY `uq_nc_discard_request` (`business_id`,`request_id`),
  ADD KEY `idx_nc_discard_original` (`business_id`,`original_id`),
  ADD KEY `original_id` (`original_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_credit_note_drafts`
--
ALTER TABLE `dte_credit_note_drafts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_nc_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_nc_active_source` (`business_id`,`source_kind`,`source_id`,`active_slot`),
  ADD KEY `idx_nc_original` (`business_id`,`original_id`,`id`),
  ADD KEY `original_id` (`original_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_debit_note_discards`
--
ALTER TABLE `dte_debit_note_discards`
  ADD PRIMARY KEY (`draft_id`),
  ADD UNIQUE KEY `uq_nd_discard_request` (`business_id`,`request_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_debit_note_drafts`
--
ALTER TABLE `dte_debit_note_drafts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_nd_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_nd_active` (`business_id`,`original_id`,`active_slot`),
  ADD KEY `idx_nd_original` (`business_id`,`original_id`,`id`),
  ADD KEY `original_id` (`original_id`),
  ADD KEY `verification_id` (`verification_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_dispatch_guide_drafts`
--
ALTER TABLE `dte_dispatch_guide_drafts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_guide_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_guide_active_dispatch` (`business_id`,`dispatch_id`,`active_slot`),
  ADD UNIQUE KEY `uq_guide_active_sale` (`business_id`,`sale_id`,`active_slot`),
  ADD UNIQUE KEY `uq_guide_discard_request` (`business_id`,`discard_request_id`),
  ADD KEY `idx_guide_history` (`business_id`,`id`),
  ADD KEY `dispatch_id` (`dispatch_id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `config_id` (`config_id`),
  ADD KEY `actor_id` (`actor_id`),
  ADD KEY `discarded_by` (`discarded_by`);

--
-- Indices de la tabla `dte_documents`
--
ALTER TABLE `dte_documents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_dte_draft_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_dte_active_sale` (`business_id`,`active_sale_id`),
  ADD KEY `idx_dte_documents_history` (`business_id`,`id`),
  ADD KEY `fk_dte_doc_sale` (`sale_id`),
  ADD KEY `fk_dte_doc_config` (`config_id`),
  ADD KEY `fk_dte_doc_actor` (`actor_id`);

--
-- Indices de la tabla `dte_external_credit_notes`
--
ALTER TABLE `dte_external_credit_notes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_external_nc_draft` (`business_id`,`draft_id`),
  ADD UNIQUE KEY `uq_external_nc_folio` (`issuer_rut`,`folio`),
  ADD UNIQUE KEY `uq_external_nc_request` (`business_id`,`request_id`),
  ADD KEY `idx_external_nc_original` (`business_id`,`original_id`,`id`),
  ADD KEY `original_id` (`original_id`),
  ADD KEY `draft_id` (`draft_id`),
  ADD KEY `verification_id` (`verification_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_guide_attempts`
--
ALTER TABLE `dte_guide_attempts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_guide_attempt_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_guide_attempt_idem` (`idempotency_key`),
  ADD UNIQUE KEY `uq_guide_attempt_folio` (`issuer_rut`,`folio`),
  ADD UNIQUE KEY `uq_guide_retry` (`retry_id`),
  ADD UNIQUE KEY `uq_guide_previous` (`previous_attempt_id`),
  ADD UNIQUE KEY `uq_guide_active_dispatch_id` (`business_id`,`dispatch_id`,`active_slot`),
  ADD UNIQUE KEY `uq_guide_active_draft_id` (`business_id`,`draft_id`,`active_slot`),
  ADD KEY `dispatch_id` (`dispatch_id`),
  ADD KEY `draft_id` (`draft_id`),
  ADD KEY `review_id` (`review_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_guide_queries`
--
ALTER TABLE `dte_guide_queries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_guide_query_history` (`business_id`,`attempt_id`,`id`),
  ADD KEY `attempt_id` (`attempt_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_guide_reconciliations`
--
ALTER TABLE `dte_guide_reconciliations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_guide_reconcile_attempt` (`business_id`,`attempt_id`),
  ADD KEY `attempt_id` (`attempt_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_lab_attempts`
--
ALTER TABLE `dte_lab_attempts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_lab_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_lab_case` (`business_id`,`case_id`),
  ADD UNIQUE KEY `uq_lab_idem` (`idempotency_key`),
  ADD UNIQUE KEY `uq_lab_reference` (`business_id`,`reference_id`),
  ADD UNIQUE KEY `uq_lab_folio` (`sandbox_rut`,`document_type`,`folio`),
  ADD KEY `actor_id` (`actor_id`),
  ADD KEY `reference_id` (`reference_id`);

--
-- Indices de la tabla `dte_lab_queries`
--
ALTER TABLE `dte_lab_queries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_lab_query` (`business_id`,`attempt_id`,`id`),
  ADD KEY `actor_id` (`actor_id`),
  ADD KEY `attempt_id` (`attempt_id`);

--
-- Indices de la tabla `dte_nc_attempts`
--
ALTER TABLE `dte_nc_attempts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_nc_attempt_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_nc_attempt_idem` (`idempotency_key`),
  ADD UNIQUE KEY `uq_nc_attempt_folio` (`issuer_rut`,`folio`),
  ADD UNIQUE KEY `uq_nc_retry` (`retry_id`),
  ADD UNIQUE KEY `uq_nc_previous` (`previous_attempt_id`),
  ADD UNIQUE KEY `uq_nc_active_draft_id` (`business_id`,`draft_id`,`active_slot`),
  ADD KEY `idx_nc_attempt_original` (`business_id`,`original_id`,`id`),
  ADD KEY `original_id` (`original_id`),
  ADD KEY `draft_id` (`draft_id`),
  ADD KEY `verification_id` (`verification_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_nc_queries`
--
ALTER TABLE `dte_nc_queries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_nc_query_history` (`business_id`,`attempt_id`,`id`),
  ADD KEY `attempt_id` (`attempt_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_nc_reconciliations`
--
ALTER TABLE `dte_nc_reconciliations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_nc_reconcile_attempt` (`business_id`,`attempt_id`),
  ADD UNIQUE KEY `uq_nc_reconcile_document` (`business_id`,`external_id`),
  ADD KEY `attempt_id` (`attempt_id`),
  ADD KEY `external_id` (`external_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_nd_attempts`
--
ALTER TABLE `dte_nd_attempts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_nd_attempt_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_nd_attempt_idem` (`idempotency_key`),
  ADD UNIQUE KEY `uq_nd_attempt_folio` (`issuer_rut`,`folio`),
  ADD UNIQUE KEY `uq_nd_retry` (`retry_id`),
  ADD UNIQUE KEY `uq_nd_previous` (`previous_attempt_id`),
  ADD UNIQUE KEY `uq_nd_active_draft_id` (`business_id`,`draft_id`,`active_slot`),
  ADD KEY `idx_nd_attempt_original` (`business_id`,`original_id`,`id`),
  ADD KEY `original_id` (`original_id`),
  ADD KEY `draft_id` (`draft_id`),
  ADD KEY `verification_id` (`verification_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_nd_queries`
--
ALTER TABLE `dte_nd_queries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_nd_query_history` (`business_id`,`attempt_id`,`id`),
  ADD KEY `attempt_id` (`attempt_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_nd_reconciliations`
--
ALTER TABLE `dte_nd_reconciliations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_nd_reconcile_attempt` (`business_id`,`attempt_id`),
  ADD KEY `attempt_id` (`attempt_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_original_documents`
--
ALTER TABLE `dte_original_documents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_dte_original_sale` (`business_id`,`sale_id`),
  ADD UNIQUE KEY `uq_dte_original_draft` (`business_id`,`draft_id`),
  ADD UNIQUE KEY `uq_dte_original_fiscal` (`environment`,`issuer_rut`,`document_type`,`folio`),
  ADD UNIQUE KEY `uq_dte_original_request` (`business_id`,`request_id`),
  ADD KEY `idx_dte_original_history` (`business_id`,`id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `draft_id` (`draft_id`),
  ADD KEY `review_id` (`review_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_original_verifications`
--
ALTER TABLE `dte_original_verifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_dte_verification_request` (`business_id`,`request_id`),
  ADD KEY `idx_dte_verification_original` (`business_id`,`original_id`,`id`),
  ADD KEY `original_id` (`original_id`),
  ADD KEY `previous_id` (`previous_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_payment_policies`
--
ALTER TABLE `dte_payment_policies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_dte_payment_policy_request` (`business_id`,`request_id`),
  ADD KEY `idx_dte_payment_policy_date` (`business_id`,`effective_on`,`id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_retry_decisions`
--
ALTER TABLE `dte_retry_decisions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_retry_decision` (`business_id`,`retry_id`),
  ADD UNIQUE KEY `uq_retry_decision_request` (`business_id`,`request_id`),
  ADD KEY `retry_id` (`retry_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_retry_requests`
--
ALTER TABLE `dte_retry_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_retry_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_retry_review` (`business_id`,`review_id`),
  ADD KEY `idx_retry_attempt` (`business_id`,`attempt_kind`,`attempt_id`,`id`),
  ADD KEY `review_id` (`review_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_review_associations`
--
ALTER TABLE `dte_review_associations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_review_assoc_attempt` (`business_id`,`attempt_kind`,`attempt_id`),
  ADD UNIQUE KEY `uq_review_assoc_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_review_assoc_folio` (`issuer_rut`,`document_type`,`folio`),
  ADD KEY `check_id` (`check_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_review_folio_checks`
--
ALTER TABLE `dte_review_folio_checks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_folio_check_review` (`business_id`,`review_id`),
  ADD KEY `idx_folio_check_attempt` (`business_id`,`attempt_kind`,`attempt_id`,`id`),
  ADD KEY `review_id` (`review_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_sale_test_attempts`
--
ALTER TABLE `dte_sale_test_attempts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sale_test_source` (`business_id`,`source_key`),
  ADD UNIQUE KEY `uq_sale_test_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_sale_test_idem` (`idempotency_key`),
  ADD UNIQUE KEY `uq_sale_test_folio` (`sandbox_rut`,`document_type`,`folio`),
  ADD KEY `idx_sale_test_sale` (`business_id`,`sale_id`,`id`),
  ADD KEY `idx_sale_test_ref` (`business_id`,`reference_id`,`id`),
  ADD KEY `actor_id` (`actor_id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `reference_id` (`reference_id`);

--
-- Indices de la tabla `dte_sandbox_attempts`
--
ALTER TABLE `dte_sandbox_attempts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sandbox_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_sandbox_payload` (`business_id`,`payload_sha256`),
  ADD UNIQUE KEY `uq_sandbox_idempotency` (`idempotency_key`),
  ADD KEY `idx_sandbox_history` (`business_id`,`id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_sandbox_files`
--
ALTER TABLE `dte_sandbox_files`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sandbox_file` (`business_id`,`attempt_id`,`file_kind`),
  ADD KEY `attempt_id` (`attempt_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_sandbox_queries`
--
ALTER TABLE `dte_sandbox_queries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sandbox_query_attempt` (`business_id`,`attempt_id`,`id`),
  ADD KEY `attempt_id` (`attempt_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `dte_tax_reviews`
--
ALTER TABLE `dte_tax_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_dte_tax_request` (`business_id`,`request_id`),
  ADD KEY `idx_dte_tax_review` (`business_id`,`document_id`,`id`),
  ADD KEY `fk_dte_tax_review_document` (`document_id`),
  ADD KEY `fk_dte_tax_review_actor` (`actor_id`);

--
-- Indices de la tabla `goods_receipts`
--
ALTER TABLE `goods_receipts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_receipts_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_receipts_doc` (`business_id`,`supplier_name`,`document_type`,`document_number`),
  ADD KEY `idx_receipts_business_date` (`business_id`,`received_at`,`id`),
  ADD KEY `fk_receipts_user` (`entered_by`);

--
-- Indices de la tabla `goods_receipt_items`
--
ALTER TABLE `goods_receipt_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_goods_receipt_items_receipt` (`receipt_id`),
  ADD KEY `idx_goods_receipt_items_product` (`product_id`);

--
-- Indices de la tabla `habitual_clients`
--
ALTER TABLE `habitual_clients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_habitual_clients_business_rut` (`business_id`,`rut`),
  ADD KEY `idx_habitual_clients_business` (`business_id`,`is_active`,`name`);

--
-- Indices de la tabla `manufacturers`
--
ALTER TABLE `manufacturers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_manufacturer_name` (`business_id`,`name`),
  ADD UNIQUE KEY `uq_manufacturer_tenant` (`business_id`,`id`);

--
-- Indices de la tabla `monthly_collection_closures`
--
ALTER TABLE `monthly_collection_closures`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_monthly_collection_revision` (`business_id`,`period_month`,`revision`),
  ADD UNIQUE KEY `uq_monthly_collection_request` (`business_id`,`request_id`),
  ADD KEY `closed_by` (`closed_by`);

--
-- Indices de la tabla `monthly_collection_reopenings`
--
ALTER TABLE `monthly_collection_reopenings`
  ADD PRIMARY KEY (`closure_id`),
  ADD UNIQUE KEY `uq_monthly_reopen_request` (`business_id`,`request_id`),
  ADD KEY `reopened_by` (`reopened_by`);

--
-- Indices de la tabla `onesignal_push_subscriptions`
--
ALTER TABLE `onesignal_push_subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tito_push_sub` (`subscription_id`),
  ADD KEY `idx_tito_push_admin` (`business_id`,`admin_user_id`),
  ADD KEY `fk_tito_push_admin` (`admin_user_id`);

--
-- Indices de la tabla `origin_catalog_events`
--
ALTER TABLE `origin_catalog_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_origin_events` (`business_id`,`id`);

--
-- Indices de la tabla `platform_business_creations`
--
ALTER TABLE `platform_business_creations`
  ADD PRIMARY KEY (`business_id`),
  ADD KEY `fk_platform_created_user` (`admin_user_id`);

--
-- Indices de la tabla `platform_sessions`
--
ALTER TABLE `platform_sessions`
  ADD PRIMARY KEY (`token_hash`),
  ADD KEY `idx_platform_expiry` (`expires_at`);

--
-- Indices de la tabla `pos_client_requests`
--
ALTER TABLE `pos_client_requests`
  ADD PRIMARY KEY (`business_id`,`request_id`),
  ADD KEY `idx_pos_client_actor` (`business_id`,`actor_id`,`created_at`),
  ADD KEY `fk_pos_client_actor` (`actor_id`),
  ADD KEY `fk_pos_client_warehouse` (`warehouse_id`),
  ADD KEY `fk_pos_client_session` (`cash_session_id`),
  ADD KEY `fk_pos_client_client` (`client_id`);

--
-- Indices de la tabla `pos_staff_events`
--
ALTER TABLE `pos_staff_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pos_staff_event` (`business_id`,`id`),
  ADD KEY `fk_pos_event_actor` (`actor_id`);

--
-- Indices de la tabla `pos_staff_permissions`
--
ALTER TABLE `pos_staff_permissions`
  ADD PRIMARY KEY (`business_id`,`user_id`),
  ADD KEY `fk_pos_perm_user` (`user_id`),
  ADD KEY `fk_pos_perm_updater` (`updated_by`);

--
-- Indices de la tabla `pos_staff_permission_changes`
--
ALTER TABLE `pos_staff_permission_changes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pos_changes` (`business_id`,`id`),
  ADD KEY `fk_pos_change_user` (`target_user_id`),
  ADD KEY `fk_pos_change_actor` (`changed_by`);

--
-- Indices de la tabla `pos_terminals`
--
ALTER TABLE `pos_terminals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pos_terminal_hash` (`token_hash`),
  ADD UNIQUE KEY `uq_terminal_cash_drawer` (`cash_drawer_id`),
  ADD KEY `idx_pos_terminal_business` (`business_id`,`warehouse_id`,`revoked_at`),
  ADD KEY `fk_pos_terminal_warehouse` (`warehouse_id`),
  ADD KEY `fk_pos_terminal_user` (`activated_by`);

--
-- Indices de la tabla `pos_terminal_pairings`
--
ALTER TABLE `pos_terminal_pairings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_terminal_code_hash` (`code_hash`),
  ADD KEY `idx_terminal_pairing_business` (`business_id`,`created_at`),
  ADD KEY `fk_terminal_pairing_warehouse` (`warehouse_id`),
  ADD KEY `fk_terminal_pairing_actor` (`created_by`),
  ADD KEY `idx_pair_target` (`business_id`,`target_terminal_id`,`redeemed_at`,`cancelled_at`);

--
-- Indices de la tabla `pos_terminal_policy`
--
ALTER TABLE `pos_terminal_policy`
  ADD PRIMARY KEY (`business_id`),
  ADD KEY `fk_terminal_policy_actor` (`changed_by`);

--
-- Indices de la tabla `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_products_sku` (`business_id`,`sku`),
  ADD UNIQUE KEY `uq_products_barcode` (`business_id`,`barcode`),
  ADD KEY `idx_products_business` (`business_id`),
  ADD KEY `fk_product_category_scope` (`business_id`,`category_id`);

--
-- Indices de la tabla `product_categories`
--
ALTER TABLE `product_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_product_category_scope` (`business_id`,`id`),
  ADD UNIQUE KEY `uq_product_category_name` (`business_id`,`name`);

--
-- Indices de la tabla `product_changes`
--
ALTER TABLE `product_changes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_product_changes_business` (`business_id`),
  ADD KEY `fk_product_changes_user` (`changed_by`),
  ADD KEY `idx_product_changes_product` (`product_id`,`created_at`);

--
-- Indices de la tabla `product_commercial_prices`
--
ALTER TABLE `product_commercial_prices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_commercial_price` (`business_id`,`product_id`,`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `uf_rate_id` (`uf_rate_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `product_creation_audit`
--
ALTER TABLE `product_creation_audit`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_prod_creation_once` (`product_id`),
  ADD KEY `idx_creation_business_recent` (`business_id`,`id`),
  ADD KEY `idx_creation_actor` (`created_by`);

--
-- Indices de la tabla `product_import_chunks`
--
ALTER TABLE `product_import_chunks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_import_chunk` (`business_id`,`import_id`,`chunk_index`),
  ADD KEY `fk_import_creator` (`created_by`);

--
-- Indices de la tabla `product_origins`
--
ALTER TABLE `product_origins`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `idx_origin_manufacturer` (`business_id`,`manufacturer_id`),
  ADD KEY `idx_origin_brand` (`business_id`,`brand_id`);

--
-- Indices de la tabla `product_price_drafts`
--
ALTER TABLE `product_price_drafts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_price_draft_request` (`business_id`,`request_id`,`row_index`),
  ADD KEY `idx_price_draft_product` (`business_id`,`product_id`,`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `uf_rate_id` (`uf_rate_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indices de la tabla `product_suppliers`
--
ALTER TABLE `product_suppliers`
  ADD PRIMARY KEY (`product_id`,`supplier_id`),
  ADD KEY `idx_product_supplier_tenant` (`business_id`,`supplier_id`);

--
-- Indices de la tabla `product_tax_versions`
--
ALTER TABLE `product_tax_versions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_product_tax_request` (`business_id`,`request_id`,`product_id`),
  ADD KEY `idx_product_tax_effective` (`business_id`,`product_id`,`effective_on`,`id`),
  ADD KEY `fk_product_tax_product` (`product_id`),
  ADD KEY `fk_product_tax_actor` (`actor_id`);

--
-- Indices de la tabla `qa_incidents`
--
ALTER TABLE `qa_incidents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_qa_incident_request` (`business_id`,`request_id`),
  ADD KEY `idx_qa_incident_filter` (`business_id`,`status`,`module_code`,`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indices de la tabla `qa_incident_events`
--
ALTER TABLE `qa_incident_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_qa_event_request` (`business_id`,`request_id`),
  ADD KEY `idx_qa_event_history` (`business_id`,`incident_id`,`id`),
  ADD KEY `incident_id` (`incident_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `quotes`
--
ALTER TABLE `quotes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_quote_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_quote_sale` (`converted_sale_id`),
  ADD KEY `idx_quote_business_date` (`business_id`,`id`),
  ADD KEY `fk_quotes_user` (`created_by`),
  ADD KEY `idx_quotes_commercial_client` (`business_id`,`client_id`,`id`);

--
-- Indices de la tabla `quote_advance_movements`
--
ALTER TABLE `quote_advance_movements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_quote_advance_request` (`business_id`,`request_id`),
  ADD KEY `idx_quote_advance_quote` (`business_id`,`quote_id`,`id`),
  ADD KEY `fk_quote_advance_quote` (`quote_id`),
  ADD KEY `fk_quote_advance_client` (`client_id`),
  ADD KEY `fk_quote_advance_actor` (`actor_id`),
  ADD KEY `fk_quote_advance_session` (`cash_session_id`);

--
-- Indices de la tabla `quote_advance_uf_snapshots`
--
ALTER TABLE `quote_advance_uf_snapshots`
  ADD PRIMARY KEY (`movement_id`),
  ADD UNIQUE KEY `uq_advance_uf_reversal` (`reverses_movement_id`),
  ADD KEY `idx_advance_uf_quote` (`business_id`,`quote_id`,`movement_id`),
  ADD KEY `quote_id` (`quote_id`),
  ADD KEY `quote_version_id` (`quote_version_id`),
  ADD KEY `uf_rate_id` (`uf_rate_id`);

--
-- Indices de la tabla `quote_commercial_versions`
--
ALTER TABLE `quote_commercial_versions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_quote_commercial_revision` (`business_id`,`quote_id`,`revision`),
  ADD KEY `idx_quote_commercial_current` (`quote_id`,`id`),
  ADD KEY `uf_rate_id` (`uf_rate_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `quote_dispatches`
--
ALTER TABLE `quote_dispatches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_quote_dispatch_sale` (`sale_id`),
  ADD UNIQUE KEY `uq_quote_dispatch_request` (`business_id`,`request_id`),
  ADD KEY `idx_quote_dispatch_quote` (`business_id`,`quote_id`,`id`),
  ADD KEY `fk_qdispatch_quote` (`quote_id`),
  ADD KEY `fk_qdispatch_res` (`business_id`,`reservation_id`),
  ADD KEY `fk_qdispatch_actor` (`actor_id`);

--
-- Indices de la tabla `quote_events`
--
ALTER TABLE `quote_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_quote_event_request` (`quote_id`,`request_id`),
  ADD KEY `idx_quote_events_business` (`business_id`,`quote_id`,`id`),
  ADD KEY `fk_quote_events_actor` (`actor_id`);

--
-- Indices de la tabla `quote_followups`
--
ALTER TABLE `quote_followups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_followup_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_followup_close` (`business_id`,`close_request_id`),
  ADD KEY `idx_followup_quote` (`business_id`,`quote_id`,`id`),
  ADD KEY `idx_followup_client` (`business_id`,`client_id`,`id`),
  ADD KEY `idx_followup_due` (`business_id`,`status`,`due_on`,`id`),
  ADD KEY `fk_followup_quote` (`quote_id`),
  ADD KEY `fk_followup_client` (`client_id`),
  ADD KEY `fk_followup_assignee` (`assigned_to`),
  ADD KEY `fk_followup_creator` (`created_by`),
  ADD KEY `fk_followup_closer` (`closed_by`);

--
-- Indices de la tabla `quote_items`
--
ALTER TABLE `quote_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_quote_items_quote` (`quote_id`),
  ADD KEY `fk_quote_items_product` (`product_id`);

--
-- Indices de la tabla `receipt_supplier_codes`
--
ALTER TABLE `receipt_supplier_codes`
  ADD PRIMARY KEY (`business_id`,`supplier_id`,`code_type`,`code_value`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indices de la tabla `receipt_supplier_snapshots`
--
ALTER TABLE `receipt_supplier_snapshots`
  ADD PRIMARY KEY (`receipt_id`),
  ADD KEY `idx_receipt_supplier_history` (`business_id`,`supplier_id`,`receipt_id`);

--
-- Indices de la tabla `receipt_warehouse_snapshots`
--
ALTER TABLE `receipt_warehouse_snapshots`
  ADD PRIMARY KEY (`receipt_id`),
  ADD KEY `idx_receipt_warehouse` (`business_id`,`warehouse_id`,`receipt_id`),
  ADD KEY `fk_receipt_location_warehouse` (`warehouse_id`);

--
-- Indices de la tabla `receipt_xml_sources`
--
ALTER TABLE `receipt_xml_sources`
  ADD PRIMARY KEY (`receipt_id`),
  ADD UNIQUE KEY `uq_receipt_xml_document` (`business_id`,`issuer_rut`,`document_type`,`folio`);

--
-- Indices de la tabla `remote_discount_requests`
--
ALTER TABLE `remote_discount_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_remote_sale` (`business_id`,`sale_request_id`),
  ADD UNIQUE KEY `uq_remote_used_sale` (`used_sale_id`),
  ADD KEY `idx_remote_business_status` (`business_id`,`status`,`expires_at`),
  ADD KEY `fk_rd_cashier` (`cashier_id`),
  ADD KEY `fk_rd_supervisor` (`decided_by`);

--
-- Indices de la tabla `replacement_coverage_events`
--
ALTER TABLE `replacement_coverage_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_repl_cov_request` (`business_id`,`request_id`),
  ADD KEY `idx_repl_cov_latest` (`business_id`,`exchange_id`,`kind`,`id`),
  ADD KEY `fk_repl_cov_exchange` (`exchange_id`);

--
-- Indices de la tabla `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sales_idempotency` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_adv104_sale_scope` (`business_id`,`id`),
  ADD KEY `idx_sales_business_date` (`business_id`,`created_at`),
  ADD KEY `fk_sales_user` (`sold_by`),
  ADD KEY `fk_sales_voided_by` (`voided_by`),
  ADD KEY `idx_sales_warehouse` (`business_id`,`warehouse_id`,`id`),
  ADD KEY `fk_sales_warehouse` (`warehouse_id`),
  ADD KEY `idx_sale_cash_session` (`business_id`,`cash_session_id`),
  ADD KEY `idx_sales_commercial_client` (`business_id`,`client_id`,`id`);

--
-- Indices de la tabla `sales_points`
--
ALTER TABLE `sales_points`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sales_point_code` (`business_id`,`code`),
  ADD UNIQUE KEY `uq_sales_point_tenant` (`business_id`,`id`),
  ADD KEY `idx_sales_point_branch` (`business_id`,`branch_id`);

--
-- Indices de la tabla `sales_point_events`
--
ALTER TABLE `sales_point_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sales_point_events` (`business_id`,`id`);

--
-- Indices de la tabla `sales_point_terminals`
--
ALTER TABLE `sales_point_terminals`
  ADD PRIMARY KEY (`terminal_id`),
  ADD KEY `idx_sales_point_terminal` (`business_id`,`sales_point_id`);

--
-- Indices de la tabla `sale_commercial_snapshots`
--
ALTER TABLE `sale_commercial_snapshots`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sale_commercial_sale` (`sale_id`),
  ADD UNIQUE KEY `uq_sale_commercial_quote` (`quote_id`),
  ADD KEY `business_id` (`business_id`),
  ADD KEY `quote_version_id` (`quote_version_id`),
  ADD KEY `uf_rate_id` (`uf_rate_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indices de la tabla `sale_commission_snapshots`
--
ALTER TABLE `sale_commission_snapshots`
  ADD PRIMARY KEY (`sale_id`),
  ADD KEY `idx_sale_commission_seller` (`business_id`,`seller_id`,`recorded_at`,`sale_id`),
  ADD KEY `fk_sale_commission_seller` (`seller_id`),
  ADD KEY `fk_sale_commission_quote` (`quote_id`),
  ADD KEY `fk_sale_commission_version` (`rate_version_id`);

--
-- Indices de la tabla `sale_discount_approvals`
--
ALTER TABLE `sale_discount_approvals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_discount_token` (`token_hash`),
  ADD UNIQUE KEY `uq_discount_sale` (`used_sale_id`),
  ADD KEY `idx_discount_business` (`business_id`,`cashier_id`,`sale_request_id`),
  ADD KEY `fk_da_cashier` (`cashier_id`),
  ADD KEY `fk_da_supervisor` (`supervisor_id`);

--
-- Indices de la tabla `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_adv104_sale_item_scope` (`sale_id`,`id`,`product_id`),
  ADD KEY `fk_sale_items_product` (`product_id`),
  ADD KEY `idx_sale_items_sale` (`sale_id`);

--
-- Indices de la tabla `sale_payment_lines`
--
ALTER TABLE `sale_payment_lines`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sale_payment_line` (`business_id`,`sale_id`,`line_number`),
  ADD KEY `idx_sale_payment_method` (`business_id`,`method`,`created_at`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indices de la tabla `sale_point_snapshots`
--
ALTER TABLE `sale_point_snapshots`
  ADD PRIMARY KEY (`sale_id`),
  ADD KEY `idx_sale_point_history` (`business_id`,`sales_point_id`,`sale_id`),
  ADD KEY `fk_sale_snapshot_branch` (`business_id`,`branch_id`);

--
-- Indices de la tabla `sale_refund_lines`
--
ALTER TABLE `sale_refund_lines`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_mixed_refund_return_payment` (`business_id`,`return_id`,`payment_line_id`),
  ADD KEY `idx_mixed_refund_payment` (`business_id`,`payment_line_id`),
  ADD KEY `return_id` (`return_id`),
  ADD KEY `payment_line_id` (`payment_line_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indices de la tabla `sale_warranty_coverages`
--
ALTER TABLE `sale_warranty_coverages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_warranty_delivery_scope` (`sale_item_id`,`unit_key`,`kind`,`advance_dispatch_key`),
  ADD KEY `idx_sale_warranty_business` (`business_id`,`kind`,`activation_status`,`id`),
  ADD KEY `idx_sale_warranty_client` (`business_id`,`client_id`,`id`),
  ADD KEY `fk_sale_warranty_sale` (`sale_id`),
  ADD KEY `fk_sale_warranty_unit` (`unit_id`),
  ADD KEY `fk_sale_warranty_policy` (`policy_id`),
  ADD KEY `fk_coverage_legacy_warranty` (`legacy_warranty_id`),
  ADD KEY `fk_warranty_advance_dispatch` (`business_id`,`advance_dispatch_id`);

--
-- Indices de la tabla `seller_commission_history`
--
ALTER TABLE `seller_commission_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_seller_commission` (`business_id`,`seller_id`,`id`),
  ADD KEY `fk_seller_commission_user` (`seller_id`),
  ADD KEY `fk_seller_commission_actor` (`changed_by`);

--
-- Indices de la tabla `serial_opening_batches`
--
ALTER TABLE `serial_opening_batches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_serial_opening_request` (`business_id`,`request_id`),
  ADD KEY `idx_serial_opening_product` (`business_id`,`product_id`,`id`),
  ADD KEY `fk_serial_opening_warehouse` (`warehouse_id`);

--
-- Indices de la tabla `serial_product_controls`
--
ALTER TABLE `serial_product_controls`
  ADD PRIMARY KEY (`product_id`),
  ADD UNIQUE KEY `uq_serial_control_tenant` (`business_id`,`product_id`);

--
-- Indices de la tabla `serial_reservations`
--
ALTER TABLE `serial_reservations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_res_request` (`business_id`,`request_id`),
  ADD UNIQUE KEY `uq_res_tenant` (`business_id`,`id`),
  ADD UNIQUE KEY `uq_res_sale` (`sale_id`),
  ADD KEY `idx_res_warehouse` (`business_id`,`warehouse_id`,`status`,`id`),
  ADD KEY `fk_res_warehouse` (`warehouse_id`),
  ADD KEY `idx_res_quote` (`business_id`,`quote_id`,`id`),
  ADD KEY `fk_serial_reservation_quote` (`quote_id`),
  ADD KEY `idx_res_expiry` (`business_id`,`status`,`expires_on`,`id`);

--
-- Indices de la tabla `serial_reservation_items`
--
ALTER TABLE `serial_reservation_items`
  ADD PRIMARY KEY (`reservation_id`,`product_id`),
  ADD KEY `idx_res_product` (`business_id`,`product_id`,`reservation_id`),
  ADD KEY `fk_res_item_parent` (`business_id`,`reservation_id`),
  ADD KEY `fk_res_item_product` (`product_id`);

--
-- Indices de la tabla `serial_sale_reversals`
--
ALTER TABLE `serial_sale_reversals`
  ADD PRIMARY KEY (`unit_id`,`sale_id`),
  ADD KEY `idx_serial_reversal_sale` (`business_id`,`sale_id`),
  ADD KEY `idx_serial_reversal_return` (`business_id`,`return_id`),
  ADD KEY `fk_serial_reversal_return` (`return_id`),
  ADD KEY `fk_serial_reversal_wh` (`warehouse_id`),
  ADD KEY `idx_serial_reversal_credit` (`business_id`,`credit_adjustment_id`),
  ADD KEY `fk_serial_reversal_credit` (`credit_adjustment_id`);

--
-- Indices de la tabla `serial_sale_snapshots`
--
ALTER TABLE `serial_sale_snapshots`
  ADD PRIMARY KEY (`sale_id`),
  ADD KEY `idx_serial_sale_client` (`business_id`,`client_id`);

--
-- Indices de la tabla `serial_sale_units`
--
ALTER TABLE `serial_sale_units`
  ADD PRIMARY KEY (`unit_id`,`sale_id`),
  ADD KEY `idx_serial_sale_units` (`business_id`,`sale_id`,`sale_item_id`),
  ADD KEY `fk_serial_sale_snapshot` (`sale_id`),
  ADD KEY `fk_serial_sale_item` (`sale_item_id`),
  ADD KEY `fk_serial_sale_warehouse` (`warehouse_id`);

--
-- Indices de la tabla `serial_units`
--
ALTER TABLE `serial_units`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_serial_unit` (`business_id`,`product_id`,`serial_number`),
  ADD KEY `idx_serial_lookup` (`business_id`,`serial_number`),
  ADD KEY `idx_serial_receipt` (`business_id`,`receipt_id`),
  ADD KEY `idx_serial_supplier` (`business_id`,`supplier_id`),
  ADD KEY `fk_serial_unit_warehouse` (`warehouse_id`),
  ADD KEY `fk_serial_unit_receipt` (`receipt_id`),
  ADD KEY `fk_serial_unit_opening` (`opening_id`);

--
-- Indices de la tabla `serial_unit_events`
--
ALTER TABLE `serial_unit_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_serial_unit_events` (`business_id`,`unit_id`,`id`),
  ADD KEY `fk_serial_event_unit` (`unit_id`);

--
-- Indices de la tabla `service_cases`
--
ALTER TABLE `service_cases`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_service_request` (`business_id`,`request_id`),
  ADD KEY `idx_service_unit` (`business_id`,`unit_id`,`status`),
  ADD KEY `idx_service_client` (`business_id`,`client_id`,`id`),
  ADD KEY `fk_service_sold` (`unit_id`,`sale_id`),
  ADD KEY `fk_service_client` (`client_id`),
  ADD KEY `fk_service_warranty` (`warranty_id`),
  ADD KEY `fk_service_creator` (`created_by`),
  ADD KEY `fk_service_prior_repair` (`prior_repair_id`),
  ADD KEY `fk_service_physical_unit` (`physical_unit_id`);

--
-- Indices de la tabla `service_case_events`
--
ALTER TABLE `service_case_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_service_event_request` (`business_id`,`request_id`),
  ADD KEY `idx_service_event_case` (`business_id`,`case_id`,`id`),
  ADD KEY `fk_service_event_case` (`case_id`),
  ADD KEY `fk_service_event_actor` (`actor_id`);

--
-- Indices de la tabla `service_repair_warranties`
--
ALTER TABLE `service_repair_warranties`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_repair_warranty_case` (`case_id`),
  ADD KEY `idx_repair_warranty_business` (`business_id`,`id`),
  ADD KEY `fk_repair_warranty_actor` (`created_by`);

--
-- Indices de la tabla `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sessions_hash` (`token_hash`),
  ADD KEY `idx_sessions_user` (`user_id`),
  ADD KEY `idx_sessions_expiry` (`expires_at`);

--
-- Indices de la tabla `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_adv104_movement_scope` (`business_id`,`sale_id`,`product_id`,`id`),
  ADD KEY `fk_stock_sale` (`sale_id`),
  ADD KEY `fk_stock_user` (`changed_by`),
  ADD KEY `idx_stock_business_date` (`business_id`,`created_at`),
  ADD KEY `idx_stock_product` (`product_id`);

--
-- Indices de la tabla `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_supplier_name` (`business_id`,`name`),
  ADD UNIQUE KEY `uq_supplier_tenant` (`business_id`,`id`),
  ADD UNIQUE KEY `uq_supplier_tax` (`business_id`,`tax_country`,`tax_id`);

--
-- Indices de la tabla `supplier_contacts`
--
ALTER TABLE `supplier_contacts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_supplier_contact_request` (`business_id`,`request_id`),
  ADD KEY `idx_supplier_contact_list` (`business_id`,`supplier_id`,`is_active`,`id`);

--
-- Indices de la tabla `unit_warranties`
--
ALTER TABLE `unit_warranties`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_unit_warranty_sale` (`unit_id`,`sale_id`),
  ADD KEY `idx_unit_warranty_client` (`business_id`,`client_id`,`id`),
  ADD KEY `fk_unit_warranty_client` (`client_id`),
  ADD KEY `fk_unit_warranty_actor` (`created_by`);

--
-- Indices de la tabla `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD UNIQUE KEY `uq_adv104_actor_scope` (`business_id`,`id`),
  ADD KEY `idx_users_business` (`business_id`),
  ADD KEY `idx_users_sales_warehouse` (`sales_warehouse_id`);

--
-- Indices de la tabla `warehouses`
--
ALTER TABLE `warehouses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_warehouses_code` (`business_id`,`code`);

--
-- Indices de la tabla `warehouse_adjustments`
--
ALTER TABLE `warehouse_adjustments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_adjustment_request` (`business_id`,`request_id`),
  ADD KEY `idx_adjustment_business_date` (`business_id`,`id`),
  ADD KEY `fk_wa_creator` (`created_by`),
  ADD KEY `fk_wa_product` (`product_id`);

--
-- Indices de la tabla `warehouse_stocks`
--
ALTER TABLE `warehouse_stocks`
  ADD PRIMARY KEY (`warehouse_id`,`product_id`),
  ADD KEY `idx_wh_stock_business` (`business_id`,`product_id`),
  ADD KEY `fk_wh_stock_product` (`product_id`);

--
-- Indices de la tabla `warehouse_transfers`
--
ALTER TABLE `warehouse_transfers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_wh_transfer_request` (`business_id`,`request_id`),
  ADD KEY `idx_wh_transfer_business` (`business_id`,`id`),
  ADD KEY `fk_wh_transfer_user` (`created_by`),
  ADD KEY `fk_wh_transfer_source` (`source_warehouse_id`),
  ADD KEY `fk_wh_transfer_target` (`target_warehouse_id`);

--
-- Indices de la tabla `warehouse_transfer_items`
--
ALTER TABLE `warehouse_transfer_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_wh_transfer_items` (`transfer_id`),
  ADD KEY `fk_wh_transfer_items_product` (`product_id`);

--
-- Indices de la tabla `warranty_coverage_events`
--
ALTER TABLE `warranty_coverage_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_warranty_event_request` (`business_id`,`request_id`),
  ADD KEY `idx_warranty_event_coverage` (`business_id`,`coverage_id`,`id`),
  ADD KEY `fk_warranty_event_coverage` (`coverage_id`);

--
-- Indices de la tabla `warranty_free_exchanges`
--
ALTER TABLE `warranty_free_exchanges`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_free_exchange_out` (`sale_id`,`root_unit_id`,`returned_unit_id`),
  ADD UNIQUE KEY `uq_free_exchange_in` (`sale_id`,`root_unit_id`,`replacement_unit_id`),
  ADD UNIQUE KEY `uq_free_exchange_request` (`business_id`,`request_id`),
  ADD KEY `idx_free_exchange_client` (`business_id`,`client_id`,`id`),
  ADD KEY `idx_free_exchange_unit` (`business_id`,`replacement_unit_id`,`id`),
  ADD KEY `fk_free_exchange_root` (`root_unit_id`,`sale_id`),
  ADD KEY `fk_free_exchange_returned` (`returned_unit_id`),
  ADD KEY `fk_free_exchange_new` (`replacement_unit_id`),
  ADD KEY `fk_free_exchange_warehouse` (`warehouse_id`),
  ADD KEY `fk_free_exchange_case` (`case_id`);

--
-- Indices de la tabla `warranty_hold_events`
--
ALTER TABLE `warranty_hold_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_hold_request` (`business_id`,`request_id`),
  ADD KEY `idx_hold_unit` (`business_id`,`unit_id`,`id`),
  ADD KEY `idx_hold_cycle` (`business_id`,`hold_event_id`,`id`),
  ADD KEY `fk_hold_unit` (`unit_id`),
  ADD KEY `fk_hold_origin_event` (`hold_event_id`),
  ADD KEY `fk_hold_warehouse` (`warehouse_id`);

--
-- Indices de la tabla `warranty_policies`
--
ALTER TABLE `warranty_policies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_warranty_policy_request` (`business_id`,`request_id`),
  ADD KEY `idx_warranty_policy_scope` (`business_id`,`kind`,`product_id`,`id`),
  ADD KEY `fk_warranty_policy_product` (`product_id`);

--
-- Indices de la tabla `warranty_replacements`
--
ALTER TABLE `warranty_replacements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_replacement_original` (`original_unit_id`,`original_sale_id`),
  ADD UNIQUE KEY `uq_replacement_new` (`replacement_unit_id`,`replacement_sale_id`),
  ADD UNIQUE KEY `uq_replacement_request` (`business_id`,`request_id`),
  ADD KEY `idx_replacement_client` (`business_id`,`client_id`,`id`),
  ADD KEY `fk_replacement_case` (`case_id`);

--
-- Indices de la tabla `warranty_suspensions`
--
ALTER TABLE `warranty_suspensions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_warranty_suspension_coverage` (`business_id`,`coverage_id`,`id`),
  ADD KEY `fk_warranty_suspension_coverage` (`coverage_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `access_roles`
--
ALTER TABLE `access_roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `access_role_events`
--
ALTER TABLE `access_role_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `advance_dispatches`
--
ALTER TABLE `advance_dispatches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `advance_reversal_executions`
--
ALTER TABLE `advance_reversal_executions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `advance_reversal_execution_items`
--
ALTER TABLE `advance_reversal_execution_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `advance_reversal_plans`
--
ALTER TABLE `advance_reversal_plans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `bank_card_settlements`
--
ALTER TABLE `bank_card_settlements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `bank_card_settlement_lines`
--
ALTER TABLE `bank_card_settlement_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `bank_reconciliation_matches`
--
ALTER TABLE `bank_reconciliation_matches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `bank_statement_entries`
--
ALTER TABLE `bank_statement_entries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `bank_transfer_allocations`
--
ALTER TABLE `bank_transfer_allocations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `bank_transfer_batches`
--
ALTER TABLE `bank_transfer_batches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `bank_transfer_receipts`
--
ALTER TABLE `bank_transfer_receipts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `branches`
--
ALTER TABLE `branches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `brands`
--
ALTER TABLE `brands`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `businesses`
--
ALTER TABLE `businesses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `business_access_events`
--
ALTER TABLE `business_access_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `business_uf_rates`
--
ALTER TABLE `business_uf_rates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cash_drawers`
--
ALTER TABLE `cash_drawers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cash_drawer_fund_history`
--
ALTER TABLE `cash_drawer_fund_history`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cash_movements`
--
ALTER TABLE `cash_movements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cash_sessions`
--
ALTER TABLE `cash_sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `client_import_batches`
--
ALTER TABLE `client_import_batches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `credit_accounts`
--
ALTER TABLE `credit_accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `credit_adjustments`
--
ALTER TABLE `credit_adjustments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `credit_adjustment_items`
--
ALTER TABLE `credit_adjustment_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `credit_cheques`
--
ALTER TABLE `credit_cheques`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `credit_cheque_events`
--
ALTER TABLE `credit_cheque_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `credit_payments`
--
ALTER TABLE `credit_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `credit_refunds`
--
ALTER TABLE `credit_refunds`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `credit_sale_approvals`
--
ALTER TABLE `credit_sale_approvals`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `customer_returns`
--
ALTER TABLE `customer_returns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `customer_return_assessments`
--
ALTER TABLE `customer_return_assessments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `customer_return_items`
--
ALTER TABLE `customer_return_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `discount_authorization_failures`
--
ALTER TABLE `discount_authorization_failures`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_attempt_reviews`
--
ALTER TABLE `dte_attempt_reviews`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_card_sale_evidence`
--
ALTER TABLE `dte_card_sale_evidence`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_commercial_attempts`
--
ALTER TABLE `dte_commercial_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_commercial_mail`
--
ALTER TABLE `dte_commercial_mail`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_commercial_queries`
--
ALTER TABLE `dte_commercial_queries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_commercial_reconciliations`
--
ALTER TABLE `dte_commercial_reconciliations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_config_versions`
--
ALTER TABLE `dte_config_versions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_credit_note_drafts`
--
ALTER TABLE `dte_credit_note_drafts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_debit_note_drafts`
--
ALTER TABLE `dte_debit_note_drafts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_dispatch_guide_drafts`
--
ALTER TABLE `dte_dispatch_guide_drafts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_documents`
--
ALTER TABLE `dte_documents`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_external_credit_notes`
--
ALTER TABLE `dte_external_credit_notes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_guide_attempts`
--
ALTER TABLE `dte_guide_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_guide_queries`
--
ALTER TABLE `dte_guide_queries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_guide_reconciliations`
--
ALTER TABLE `dte_guide_reconciliations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_lab_attempts`
--
ALTER TABLE `dte_lab_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_lab_queries`
--
ALTER TABLE `dte_lab_queries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_nc_attempts`
--
ALTER TABLE `dte_nc_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_nc_queries`
--
ALTER TABLE `dte_nc_queries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_nc_reconciliations`
--
ALTER TABLE `dte_nc_reconciliations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_nd_attempts`
--
ALTER TABLE `dte_nd_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_nd_queries`
--
ALTER TABLE `dte_nd_queries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_nd_reconciliations`
--
ALTER TABLE `dte_nd_reconciliations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_original_documents`
--
ALTER TABLE `dte_original_documents`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_original_verifications`
--
ALTER TABLE `dte_original_verifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_payment_policies`
--
ALTER TABLE `dte_payment_policies`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_retry_decisions`
--
ALTER TABLE `dte_retry_decisions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_retry_requests`
--
ALTER TABLE `dte_retry_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_review_associations`
--
ALTER TABLE `dte_review_associations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_review_folio_checks`
--
ALTER TABLE `dte_review_folio_checks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_sale_test_attempts`
--
ALTER TABLE `dte_sale_test_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_sandbox_attempts`
--
ALTER TABLE `dte_sandbox_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_sandbox_files`
--
ALTER TABLE `dte_sandbox_files`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_sandbox_queries`
--
ALTER TABLE `dte_sandbox_queries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dte_tax_reviews`
--
ALTER TABLE `dte_tax_reviews`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `goods_receipts`
--
ALTER TABLE `goods_receipts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `goods_receipt_items`
--
ALTER TABLE `goods_receipt_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `habitual_clients`
--
ALTER TABLE `habitual_clients`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `manufacturers`
--
ALTER TABLE `manufacturers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `monthly_collection_closures`
--
ALTER TABLE `monthly_collection_closures`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `onesignal_push_subscriptions`
--
ALTER TABLE `onesignal_push_subscriptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `origin_catalog_events`
--
ALTER TABLE `origin_catalog_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `pos_staff_events`
--
ALTER TABLE `pos_staff_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `pos_staff_permission_changes`
--
ALTER TABLE `pos_staff_permission_changes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `pos_terminals`
--
ALTER TABLE `pos_terminals`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `pos_terminal_pairings`
--
ALTER TABLE `pos_terminal_pairings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `product_categories`
--
ALTER TABLE `product_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `product_changes`
--
ALTER TABLE `product_changes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `product_commercial_prices`
--
ALTER TABLE `product_commercial_prices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `product_creation_audit`
--
ALTER TABLE `product_creation_audit`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `product_import_chunks`
--
ALTER TABLE `product_import_chunks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `product_price_drafts`
--
ALTER TABLE `product_price_drafts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `product_tax_versions`
--
ALTER TABLE `product_tax_versions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `qa_incidents`
--
ALTER TABLE `qa_incidents`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `qa_incident_events`
--
ALTER TABLE `qa_incident_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `quotes`
--
ALTER TABLE `quotes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `quote_advance_movements`
--
ALTER TABLE `quote_advance_movements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `quote_commercial_versions`
--
ALTER TABLE `quote_commercial_versions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `quote_dispatches`
--
ALTER TABLE `quote_dispatches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `quote_events`
--
ALTER TABLE `quote_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `quote_followups`
--
ALTER TABLE `quote_followups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `quote_items`
--
ALTER TABLE `quote_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `remote_discount_requests`
--
ALTER TABLE `remote_discount_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `replacement_coverage_events`
--
ALTER TABLE `replacement_coverage_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `sales`
--
ALTER TABLE `sales`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `sales_points`
--
ALTER TABLE `sales_points`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `sales_point_events`
--
ALTER TABLE `sales_point_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `sale_commercial_snapshots`
--
ALTER TABLE `sale_commercial_snapshots`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `sale_discount_approvals`
--
ALTER TABLE `sale_discount_approvals`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `sale_payment_lines`
--
ALTER TABLE `sale_payment_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `sale_refund_lines`
--
ALTER TABLE `sale_refund_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `sale_warranty_coverages`
--
ALTER TABLE `sale_warranty_coverages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `seller_commission_history`
--
ALTER TABLE `seller_commission_history`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `serial_opening_batches`
--
ALTER TABLE `serial_opening_batches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `serial_reservations`
--
ALTER TABLE `serial_reservations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `serial_units`
--
ALTER TABLE `serial_units`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `serial_unit_events`
--
ALTER TABLE `serial_unit_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `service_cases`
--
ALTER TABLE `service_cases`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `service_case_events`
--
ALTER TABLE `service_case_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `service_repair_warranties`
--
ALTER TABLE `service_repair_warranties`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `sessions`
--
ALTER TABLE `sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `supplier_contacts`
--
ALTER TABLE `supplier_contacts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `unit_warranties`
--
ALTER TABLE `unit_warranties`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `warehouses`
--
ALTER TABLE `warehouses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `warehouse_adjustments`
--
ALTER TABLE `warehouse_adjustments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `warehouse_transfers`
--
ALTER TABLE `warehouse_transfers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `warehouse_transfer_items`
--
ALTER TABLE `warehouse_transfer_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `warranty_coverage_events`
--
ALTER TABLE `warranty_coverage_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `warranty_free_exchanges`
--
ALTER TABLE `warranty_free_exchanges`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `warranty_hold_events`
--
ALTER TABLE `warranty_hold_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `warranty_policies`
--
ALTER TABLE `warranty_policies`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `warranty_replacements`
--
ALTER TABLE `warranty_replacements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `warranty_suspensions`
--
ALTER TABLE `warranty_suspensions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `access_roles`
--
ALTER TABLE `access_roles`
  ADD CONSTRAINT `fk_access_role_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `access_role_events`
--
ALTER TABLE `access_role_events`
  ADD CONSTRAINT `fk_access_event_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `access_role_permissions`
--
ALTER TABLE `access_role_permissions`
  ADD CONSTRAINT `fk_access_permission_role` FOREIGN KEY (`business_id`,`role_id`) REFERENCES `access_roles` (`business_id`, `id`);

--
-- Filtros para la tabla `access_user_branches`
--
ALTER TABLE `access_user_branches`
  ADD CONSTRAINT `fk_access_branch_org` FOREIGN KEY (`business_id`,`branch_id`) REFERENCES `branches` (`business_id`, `id`),
  ADD CONSTRAINT `fk_access_branch_scope` FOREIGN KEY (`user_id`,`business_id`) REFERENCES `access_user_branch_scopes` (`user_id`, `business_id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `access_user_branch_scopes`
--
ALTER TABLE `access_user_branch_scopes`
  ADD CONSTRAINT `fk_access_scope_assignment` FOREIGN KEY (`user_id`) REFERENCES `access_user_roles` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_access_scope_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `access_user_roles`
--
ALTER TABLE `access_user_roles`
  ADD CONSTRAINT `fk_access_assignment_role` FOREIGN KEY (`business_id`,`role_id`) REFERENCES `access_roles` (`business_id`, `id`),
  ADD CONSTRAINT `fk_access_assignment_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `advance_dispatches`
--
ALTER TABLE `advance_dispatches`
  ADD CONSTRAINT `advance_dispatches_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `advance_dispatches_ibfk_2` FOREIGN KEY (`reservation_id`) REFERENCES `serial_reservations` (`id`),
  ADD CONSTRAINT `advance_dispatches_ibfk_3` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `advance_dispatches_ibfk_4` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`),
  ADD CONSTRAINT `advance_dispatches_ibfk_5` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `advance_dispatches_ibfk_6` FOREIGN KEY (`test_invoice_attempt_id`) REFERENCES `dte_sale_test_attempts` (`id`);

--
-- Filtros para la tabla `advance_dispatch_items`
--
ALTER TABLE `advance_dispatch_items`
  ADD CONSTRAINT `advance_dispatch_items_ibfk_1` FOREIGN KEY (`business_id`,`dispatch_id`) REFERENCES `advance_dispatches` (`business_id`, `id`),
  ADD CONSTRAINT `advance_dispatch_items_ibfk_2` FOREIGN KEY (`sale_item_id`) REFERENCES `sale_items` (`id`),
  ADD CONSTRAINT `advance_dispatch_items_ibfk_3` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `advance_dispatch_items_ibfk_4` FOREIGN KEY (`stock_movement_id`) REFERENCES `stock_movements` (`id`);

--
-- Filtros para la tabla `advance_dispatch_units`
--
ALTER TABLE `advance_dispatch_units`
  ADD CONSTRAINT `advance_dispatch_units_ibfk_1` FOREIGN KEY (`business_id`,`dispatch_id`,`product_id`) REFERENCES `advance_dispatch_items` (`business_id`, `dispatch_id`, `product_id`),
  ADD CONSTRAINT `advance_dispatch_units_ibfk_2` FOREIGN KEY (`unit_id`) REFERENCES `serial_units` (`id`);

--
-- Filtros para la tabla `advance_reversal_executions`
--
ALTER TABLE `advance_reversal_executions`
  ADD CONSTRAINT `fk_adv_exec_actor` FOREIGN KEY (`business_id`,`executed_by`) REFERENCES `users` (`business_id`, `id`),
  ADD CONSTRAINT `fk_adv_exec_plan` FOREIGN KEY (`business_id`,`plan_id`,`sale_id`) REFERENCES `advance_reversal_plans` (`business_id`, `id`, `sale_id`),
  ADD CONSTRAINT `fk_adv_exec_sale` FOREIGN KEY (`business_id`,`sale_id`) REFERENCES `sales` (`business_id`, `id`);

--
-- Filtros para la tabla `advance_reversal_execution_items`
--
ALTER TABLE `advance_reversal_execution_items`
  ADD CONSTRAINT `fk_adv_exec_dispatch_line` FOREIGN KEY (`business_id`,`dispatch_id`,`product_id`,`sale_item_id`) REFERENCES `advance_dispatch_items` (`business_id`, `dispatch_id`, `product_id`, `sale_item_id`),
  ADD CONSTRAINT `fk_adv_exec_item_dispatch` FOREIGN KEY (`business_id`,`sale_id`,`dispatch_id`) REFERENCES `advance_dispatches` (`business_id`, `sale_id`, `id`),
  ADD CONSTRAINT `fk_adv_exec_item_header` FOREIGN KEY (`business_id`,`execution_id`,`sale_id`) REFERENCES `advance_reversal_executions` (`business_id`, `id`, `sale_id`),
  ADD CONSTRAINT `fk_adv_exec_item_sale` FOREIGN KEY (`sale_id`,`sale_item_id`,`product_id`) REFERENCES `sale_items` (`sale_id`, `id`, `product_id`),
  ADD CONSTRAINT `fk_adv_exec_stock_move` FOREIGN KEY (`business_id`,`sale_id`,`product_id`,`stock_movement_id`) REFERENCES `stock_movements` (`business_id`, `sale_id`, `product_id`, `id`);

--
-- Filtros para la tabla `advance_reversal_execution_units`
--
ALTER TABLE `advance_reversal_execution_units`
  ADD CONSTRAINT `fk_adv_exec_unit_dispatch` FOREIGN KEY (`business_id`,`dispatch_id`,`product_id`,`unit_id`) REFERENCES `advance_dispatch_units` (`business_id`, `dispatch_id`, `product_id`, `unit_id`),
  ADD CONSTRAINT `fk_adv_exec_unit_item` FOREIGN KEY (`business_id`,`execution_item_id`,`dispatch_id`,`product_id`) REFERENCES `advance_reversal_execution_items` (`business_id`, `id`, `dispatch_id`, `product_id`);

--
-- Filtros para la tabla `advance_reversal_plans`
--
ALTER TABLE `advance_reversal_plans`
  ADD CONSTRAINT `advance_reversal_plans_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `advance_reversal_plans_ibfk_2` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `advance_reversal_plans_ibfk_3` FOREIGN KEY (`reservation_id`) REFERENCES `serial_reservations` (`id`),
  ADD CONSTRAINT `advance_reversal_plans_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `advance_warranty_terms`
--
ALTER TABLE `advance_warranty_terms`
  ADD CONSTRAINT `advance_warranty_terms_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `advance_warranty_terms_ibfk_2` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `advance_warranty_terms_ibfk_3` FOREIGN KEY (`sale_item_id`) REFERENCES `sale_items` (`id`),
  ADD CONSTRAINT `advance_warranty_terms_ibfk_4` FOREIGN KEY (`policy_id`) REFERENCES `warranty_policies` (`id`);

--
-- Filtros para la tabla `bank_card_settlements`
--
ALTER TABLE `bank_card_settlements`
  ADD CONSTRAINT `bank_card_settlements_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `bank_card_settlements_ibfk_2` FOREIGN KEY (`bank_entry_id`) REFERENCES `bank_statement_entries` (`id`),
  ADD CONSTRAINT `bank_card_settlements_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bank_card_settlements_ibfk_4` FOREIGN KEY (`reversed_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `bank_card_settlement_lines`
--
ALTER TABLE `bank_card_settlement_lines`
  ADD CONSTRAINT `bank_card_settlement_lines_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `bank_card_settlement_lines_ibfk_2` FOREIGN KEY (`settlement_id`) REFERENCES `bank_card_settlements` (`id`);

--
-- Filtros para la tabla `bank_reconciliation_matches`
--
ALTER TABLE `bank_reconciliation_matches`
  ADD CONSTRAINT `bank_reconciliation_matches_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `bank_reconciliation_matches_ibfk_2` FOREIGN KEY (`bank_entry_id`) REFERENCES `bank_statement_entries` (`id`),
  ADD CONSTRAINT `bank_reconciliation_matches_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bank_reconciliation_matches_ibfk_4` FOREIGN KEY (`reversed_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `bank_statement_entries`
--
ALTER TABLE `bank_statement_entries`
  ADD CONSTRAINT `bank_statement_entries_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `bank_statement_entries_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `bank_transfer_allocations`
--
ALTER TABLE `bank_transfer_allocations`
  ADD CONSTRAINT `bank_transfer_allocations_ibfk_1` FOREIGN KEY (`reversed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bank_transfer_allocations_ibfk_2` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `bank_transfer_allocations_ibfk_3` FOREIGN KEY (`transfer_id`) REFERENCES `bank_transfer_receipts` (`id`),
  ADD CONSTRAINT `bank_transfer_allocations_ibfk_4` FOREIGN KEY (`batch_id`) REFERENCES `bank_transfer_batches` (`id`),
  ADD CONSTRAINT `bank_transfer_allocations_ibfk_5` FOREIGN KEY (`account_id`) REFERENCES `credit_accounts` (`id`),
  ADD CONSTRAINT `bank_transfer_allocations_ibfk_6` FOREIGN KEY (`payment_id`) REFERENCES `credit_payments` (`id`),
  ADD CONSTRAINT `bank_transfer_allocations_ibfk_7` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `bank_transfer_batches`
--
ALTER TABLE `bank_transfer_batches`
  ADD CONSTRAINT `bank_transfer_batches_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `bank_transfer_batches_ibfk_2` FOREIGN KEY (`transfer_id`) REFERENCES `bank_transfer_receipts` (`id`),
  ADD CONSTRAINT `bank_transfer_batches_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `bank_transfer_receipts`
--
ALTER TABLE `bank_transfer_receipts`
  ADD CONSTRAINT `bank_transfer_receipts_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `bank_transfer_receipts_ibfk_2` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bank_transfer_receipts_ibfk_3` FOREIGN KEY (`bank_entry_id`) REFERENCES `bank_statement_entries` (`id`),
  ADD CONSTRAINT `bank_transfer_receipts_ibfk_4` FOREIGN KEY (`client_id`) REFERENCES `habitual_clients` (`id`),
  ADD CONSTRAINT `bank_transfer_receipts_ibfk_5` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `bank_transfer_sale_references`
--
ALTER TABLE `bank_transfer_sale_references`
  ADD CONSTRAINT `bank_transfer_sale_references_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `bank_transfer_sale_references_ibfk_2` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `bank_transfer_sale_references_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `branches`
--
ALTER TABLE `branches`
  ADD CONSTRAINT `fk_org_branch_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `branch_warehouses`
--
ALTER TABLE `branch_warehouses`
  ADD CONSTRAINT `fk_org_bw_branch` FOREIGN KEY (`business_id`,`branch_id`) REFERENCES `branches` (`business_id`, `id`),
  ADD CONSTRAINT `fk_org_bw_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- Filtros para la tabla `brands`
--
ALTER TABLE `brands`
  ADD CONSTRAINT `fk_brand_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_brand_manufacturer` FOREIGN KEY (`business_id`,`manufacturer_id`) REFERENCES `manufacturers` (`business_id`, `id`);

--
-- Filtros para la tabla `business_access_events`
--
ALTER TABLE `business_access_events`
  ADD CONSTRAINT `fk_platform_event_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `business_access_state`
--
ALTER TABLE `business_access_state`
  ADD CONSTRAINT `fk_platform_access_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `business_currency_settings`
--
ALTER TABLE `business_currency_settings`
  ADD CONSTRAINT `business_currency_settings_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `business_currency_settings_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `business_profiles`
--
ALTER TABLE `business_profiles`
  ADD CONSTRAINT `fk_org_profile_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `business_uf_rates`
--
ALTER TABLE `business_uf_rates`
  ADD CONSTRAINT `business_uf_rates_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `business_uf_rates_ibfk_2` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `cash_drawers`
--
ALTER TABLE `cash_drawers`
  ADD CONSTRAINT `fk_cash_drawer_assigned` FOREIGN KEY (`assigned_cashier_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_cash_drawer_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_cash_drawer_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_cash_drawer_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- Filtros para la tabla `cash_drawer_fund_history`
--
ALTER TABLE `cash_drawer_fund_history`
  ADD CONSTRAINT `fk_fund_history_actor` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_fund_history_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_fund_history_drawer` FOREIGN KEY (`drawer_id`) REFERENCES `cash_drawers` (`id`);

--
-- Filtros para la tabla `cash_movements`
--
ALTER TABLE `cash_movements`
  ADD CONSTRAINT `fk_cash_movement_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_cash_movement_credit_refund` FOREIGN KEY (`source_credit_refund_id`) REFERENCES `credit_refunds` (`id`),
  ADD CONSTRAINT `fk_cash_movement_payment` FOREIGN KEY (`source_credit_payment_id`) REFERENCES `credit_payments` (`id`),
  ADD CONSTRAINT `fk_cash_movement_return` FOREIGN KEY (`source_customer_return_id`) REFERENCES `customer_returns` (`id`),
  ADD CONSTRAINT `fk_cash_movement_sale` FOREIGN KEY (`source_sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `fk_cash_movement_session` FOREIGN KEY (`business_id`,`cash_session_id`) REFERENCES `cash_sessions` (`business_id`, `id`),
  ADD CONSTRAINT `fk_cash_quote_advance` FOREIGN KEY (`source_quote_advance_id`) REFERENCES `quote_advance_movements` (`id`);

--
-- Filtros para la tabla `cash_policy`
--
ALTER TABLE `cash_policy`
  ADD CONSTRAINT `fk_cash_policy_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_cash_policy_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `cash_sessions`
--
ALTER TABLE `cash_sessions`
  ADD CONSTRAINT `fk_cash_session_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_cash_session_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_cash_session_drawer` FOREIGN KEY (`business_id`,`drawer_id`,`warehouse_id`) REFERENCES `cash_drawers` (`business_id`, `id`, `warehouse_id`);

--
-- Filtros para la tabla `client_import_batches`
--
ALTER TABLE `client_import_batches`
  ADD CONSTRAINT `fk_client_import_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_client_import_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `credit_accounts`
--
ALTER TABLE `credit_accounts`
  ADD CONSTRAINT `fk_credit_account_author` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_credit_account_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_credit_account_client` FOREIGN KEY (`client_id`) REFERENCES `habitual_clients` (`id`),
  ADD CONSTRAINT `fk_credit_account_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`);

--
-- Filtros para la tabla `credit_adjustments`
--
ALTER TABLE `credit_adjustments`
  ADD CONSTRAINT `fk_credit_adj_account` FOREIGN KEY (`account_id`) REFERENCES `credit_accounts` (`id`),
  ADD CONSTRAINT `fk_credit_adj_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_credit_adj_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `credit_adjustment_items`
--
ALTER TABLE `credit_adjustment_items`
  ADD CONSTRAINT `fk_credit_adj_items_adjustment` FOREIGN KEY (`adjustment_id`) REFERENCES `credit_adjustments` (`id`),
  ADD CONSTRAINT `fk_credit_adj_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_credit_adj_items_saleitem` FOREIGN KEY (`sale_item_id`) REFERENCES `sale_items` (`id`);

--
-- Filtros para la tabla `credit_cheques`
--
ALTER TABLE `credit_cheques`
  ADD CONSTRAINT `credit_cheques_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `credit_cheques_ibfk_2` FOREIGN KEY (`account_id`) REFERENCES `credit_accounts` (`id`),
  ADD CONSTRAINT `credit_cheques_ibfk_3` FOREIGN KEY (`client_id`) REFERENCES `habitual_clients` (`id`),
  ADD CONSTRAINT `credit_cheques_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `credit_cheque_collections`
--
ALTER TABLE `credit_cheque_collections`
  ADD CONSTRAINT `credit_cheque_collections_ibfk_1` FOREIGN KEY (`cheque_id`) REFERENCES `credit_cheques` (`id`),
  ADD CONSTRAINT `credit_cheque_collections_ibfk_2` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `credit_cheque_collections_ibfk_3` FOREIGN KEY (`account_id`) REFERENCES `credit_accounts` (`id`),
  ADD CONSTRAINT `credit_cheque_collections_ibfk_4` FOREIGN KEY (`payment_id`) REFERENCES `credit_payments` (`id`),
  ADD CONSTRAINT `credit_cheque_collections_ibfk_5` FOREIGN KEY (`collected_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `credit_cheque_events`
--
ALTER TABLE `credit_cheque_events`
  ADD CONSTRAINT `credit_cheque_events_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `credit_cheque_events_ibfk_2` FOREIGN KEY (`cheque_id`) REFERENCES `credit_cheques` (`id`),
  ADD CONSTRAINT `credit_cheque_events_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `credit_initial_payment_lines`
--
ALTER TABLE `credit_initial_payment_lines`
  ADD CONSTRAINT `credit_initial_payment_lines_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `credit_payments` (`id`),
  ADD CONSTRAINT `credit_initial_payment_lines_ibfk_2` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `credit_initial_payment_lines_ibfk_3` FOREIGN KEY (`account_id`) REFERENCES `credit_accounts` (`id`);

--
-- Filtros para la tabla `credit_installment_plans`
--
ALTER TABLE `credit_installment_plans`
  ADD CONSTRAINT `credit_installment_plans_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `credit_accounts` (`id`),
  ADD CONSTRAINT `credit_installment_plans_ibfk_2` FOREIGN KEY (`initial_payment_id`) REFERENCES `credit_payments` (`id`),
  ADD CONSTRAINT `credit_installment_plans_ibfk_3` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `credit_installment_plans_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `credit_payments`
--
ALTER TABLE `credit_payments`
  ADD CONSTRAINT `fk_credit_payment_advance` FOREIGN KEY (`advance_quote_id`) REFERENCES `quotes` (`id`),
  ADD CONSTRAINT `fk_credit_payment_cash_session` FOREIGN KEY (`business_id`,`cash_session_id`) REFERENCES `cash_sessions` (`business_id`, `id`),
  ADD CONSTRAINT `fk_credit_payments_account` FOREIGN KEY (`account_id`) REFERENCES `credit_accounts` (`id`),
  ADD CONSTRAINT `fk_credit_payments_author` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_credit_payments_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `credit_refunds`
--
ALTER TABLE `credit_refunds`
  ADD CONSTRAINT `fk_credit_refund_account` FOREIGN KEY (`account_id`) REFERENCES `credit_accounts` (`id`),
  ADD CONSTRAINT `fk_credit_refund_author` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_credit_refund_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_credit_refund_cash_session` FOREIGN KEY (`business_id`,`cash_session_id`) REFERENCES `cash_sessions` (`business_id`, `id`);

--
-- Filtros para la tabla `credit_refund_payment_links`
--
ALTER TABLE `credit_refund_payment_links`
  ADD CONSTRAINT `credit_refund_payment_links_ibfk_1` FOREIGN KEY (`refund_id`) REFERENCES `credit_refunds` (`id`),
  ADD CONSTRAINT `credit_refund_payment_links_ibfk_2` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `credit_refund_payment_links_ibfk_3` FOREIGN KEY (`account_id`) REFERENCES `credit_accounts` (`id`),
  ADD CONSTRAINT `credit_refund_payment_links_ibfk_4` FOREIGN KEY (`payment_id`) REFERENCES `credit_payments` (`id`);

--
-- Filtros para la tabla `credit_sale_approvals`
--
ALTER TABLE `credit_sale_approvals`
  ADD CONSTRAINT `credit_sale_approvals_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `credit_sale_approvals_ibfk_2` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `credit_sale_approvals_ibfk_3` FOREIGN KEY (`client_id`) REFERENCES `habitual_clients` (`id`),
  ADD CONSTRAINT `credit_sale_approvals_ibfk_4` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `credit_sale_approvals_ibfk_5` FOREIGN KEY (`used_sale_id`) REFERENCES `sales` (`id`);

--
-- Filtros para la tabla `credit_uf_accounts`
--
ALTER TABLE `credit_uf_accounts`
  ADD CONSTRAINT `credit_uf_accounts_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `credit_accounts` (`id`),
  ADD CONSTRAINT `credit_uf_accounts_ibfk_2` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `credit_uf_accounts_ibfk_3` FOREIGN KEY (`sale_snapshot_id`) REFERENCES `sale_commercial_snapshots` (`id`),
  ADD CONSTRAINT `credit_uf_accounts_ibfk_4` FOREIGN KEY (`origin_uf_rate_id`) REFERENCES `business_uf_rates` (`id`),
  ADD CONSTRAINT `credit_uf_accounts_ibfk_5` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `credit_uf_payment_snapshots`
--
ALTER TABLE `credit_uf_payment_snapshots`
  ADD CONSTRAINT `credit_uf_payment_snapshots_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `credit_payments` (`id`),
  ADD CONSTRAINT `credit_uf_payment_snapshots_ibfk_2` FOREIGN KEY (`account_id`) REFERENCES `credit_uf_accounts` (`account_id`),
  ADD CONSTRAINT `credit_uf_payment_snapshots_ibfk_3` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `credit_uf_payment_snapshots_ibfk_4` FOREIGN KEY (`uf_rate_id`) REFERENCES `business_uf_rates` (`id`);

--
-- Filtros para la tabla `customer_returns`
--
ALTER TABLE `customer_returns`
  ADD CONSTRAINT `fk_customer_return_cash_session` FOREIGN KEY (`business_id`,`refund_cash_session_id`) REFERENCES `cash_sessions` (`business_id`, `id`),
  ADD CONSTRAINT `fk_customer_returns_author` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_customer_returns_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_customer_returns_refunder` FOREIGN KEY (`refunded_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_customer_returns_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`);

--
-- Filtros para la tabla `customer_return_items`
--
ALTER TABLE `customer_return_items`
  ADD CONSTRAINT `fk_customer_return_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_customer_return_items_return` FOREIGN KEY (`return_id`) REFERENCES `customer_returns` (`id`),
  ADD CONSTRAINT `fk_customer_return_items_sale_item` FOREIGN KEY (`sale_item_id`) REFERENCES `sale_items` (`id`);

--
-- Filtros para la tabla `discount_authorization_failures`
--
ALTER TABLE `discount_authorization_failures`
  ADD CONSTRAINT `fk_daf_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_daf_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_attempt_reviews`
--
ALTER TABLE `dte_attempt_reviews`
  ADD CONSTRAINT `dte_attempt_reviews_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_attempt_reviews_ibfk_2` FOREIGN KEY (`review_of_id`) REFERENCES `dte_attempt_reviews` (`id`),
  ADD CONSTRAINT `dte_attempt_reviews_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_card_sale_evidence`
--
ALTER TABLE `dte_card_sale_evidence`
  ADD CONSTRAINT `dte_card_sale_evidence_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_card_sale_evidence_ibfk_2` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `dte_card_sale_evidence_ibfk_3` FOREIGN KEY (`policy_id`) REFERENCES `dte_payment_policies` (`id`),
  ADD CONSTRAINT `dte_card_sale_evidence_ibfk_4` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_commercial_attempts`
--
ALTER TABLE `dte_commercial_attempts`
  ADD CONSTRAINT `dte_commercial_attempts_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_commercial_attempts_ibfk_2` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `dte_commercial_attempts_ibfk_3` FOREIGN KEY (`draft_id`) REFERENCES `dte_documents` (`id`),
  ADD CONSTRAINT `dte_commercial_attempts_ibfk_4` FOREIGN KEY (`review_id`) REFERENCES `dte_tax_reviews` (`id`),
  ADD CONSTRAINT `dte_commercial_attempts_ibfk_5` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_commercial_mail`
--
ALTER TABLE `dte_commercial_mail`
  ADD CONSTRAINT `dte_commercial_mail_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_commercial_mail_ibfk_2` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `dte_commercial_mail_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_commercial_queries`
--
ALTER TABLE `dte_commercial_queries`
  ADD CONSTRAINT `dte_commercial_queries_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_commercial_queries_ibfk_2` FOREIGN KEY (`attempt_id`) REFERENCES `dte_commercial_attempts` (`id`),
  ADD CONSTRAINT `dte_commercial_queries_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_commercial_reconciliations`
--
ALTER TABLE `dte_commercial_reconciliations`
  ADD CONSTRAINT `dte_commercial_reconciliations_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_commercial_reconciliations_ibfk_2` FOREIGN KEY (`attempt_id`) REFERENCES `dte_commercial_attempts` (`id`),
  ADD CONSTRAINT `dte_commercial_reconciliations_ibfk_3` FOREIGN KEY (`original_id`) REFERENCES `dte_original_documents` (`id`),
  ADD CONSTRAINT `dte_commercial_reconciliations_ibfk_4` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_config_versions`
--
ALTER TABLE `dte_config_versions`
  ADD CONSTRAINT `fk_dte_config_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_dte_config_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `dte_credit_note_discards`
--
ALTER TABLE `dte_credit_note_discards`
  ADD CONSTRAINT `dte_credit_note_discards_ibfk_1` FOREIGN KEY (`draft_id`) REFERENCES `dte_credit_note_drafts` (`id`),
  ADD CONSTRAINT `dte_credit_note_discards_ibfk_2` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_credit_note_discards_ibfk_3` FOREIGN KEY (`original_id`) REFERENCES `dte_original_documents` (`id`),
  ADD CONSTRAINT `dte_credit_note_discards_ibfk_4` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_credit_note_drafts`
--
ALTER TABLE `dte_credit_note_drafts`
  ADD CONSTRAINT `dte_credit_note_drafts_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_credit_note_drafts_ibfk_2` FOREIGN KEY (`original_id`) REFERENCES `dte_original_documents` (`id`),
  ADD CONSTRAINT `dte_credit_note_drafts_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_debit_note_discards`
--
ALTER TABLE `dte_debit_note_discards`
  ADD CONSTRAINT `dte_debit_note_discards_ibfk_1` FOREIGN KEY (`draft_id`) REFERENCES `dte_debit_note_drafts` (`id`),
  ADD CONSTRAINT `dte_debit_note_discards_ibfk_2` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_debit_note_discards_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_debit_note_drafts`
--
ALTER TABLE `dte_debit_note_drafts`
  ADD CONSTRAINT `dte_debit_note_drafts_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_debit_note_drafts_ibfk_2` FOREIGN KEY (`original_id`) REFERENCES `dte_original_documents` (`id`),
  ADD CONSTRAINT `dte_debit_note_drafts_ibfk_3` FOREIGN KEY (`verification_id`) REFERENCES `dte_original_verifications` (`id`),
  ADD CONSTRAINT `dte_debit_note_drafts_ibfk_4` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_dispatch_guide_drafts`
--
ALTER TABLE `dte_dispatch_guide_drafts`
  ADD CONSTRAINT `dte_dispatch_guide_drafts_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_dispatch_guide_drafts_ibfk_2` FOREIGN KEY (`dispatch_id`) REFERENCES `quote_dispatches` (`id`),
  ADD CONSTRAINT `dte_dispatch_guide_drafts_ibfk_3` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `dte_dispatch_guide_drafts_ibfk_4` FOREIGN KEY (`config_id`) REFERENCES `dte_config_versions` (`id`),
  ADD CONSTRAINT `dte_dispatch_guide_drafts_ibfk_5` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `dte_dispatch_guide_drafts_ibfk_6` FOREIGN KEY (`discarded_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_documents`
--
ALTER TABLE `dte_documents`
  ADD CONSTRAINT `fk_dte_doc_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_dte_doc_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_dte_doc_config` FOREIGN KEY (`config_id`) REFERENCES `dte_config_versions` (`id`),
  ADD CONSTRAINT `fk_dte_doc_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`);

--
-- Filtros para la tabla `dte_external_credit_notes`
--
ALTER TABLE `dte_external_credit_notes`
  ADD CONSTRAINT `dte_external_credit_notes_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_external_credit_notes_ibfk_2` FOREIGN KEY (`original_id`) REFERENCES `dte_original_documents` (`id`),
  ADD CONSTRAINT `dte_external_credit_notes_ibfk_3` FOREIGN KEY (`draft_id`) REFERENCES `dte_credit_note_drafts` (`id`),
  ADD CONSTRAINT `dte_external_credit_notes_ibfk_4` FOREIGN KEY (`verification_id`) REFERENCES `dte_original_verifications` (`id`),
  ADD CONSTRAINT `dte_external_credit_notes_ibfk_5` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_guide_attempts`
--
ALTER TABLE `dte_guide_attempts`
  ADD CONSTRAINT `dte_guide_attempts_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_guide_attempts_ibfk_2` FOREIGN KEY (`dispatch_id`) REFERENCES `quote_dispatches` (`id`),
  ADD CONSTRAINT `dte_guide_attempts_ibfk_3` FOREIGN KEY (`draft_id`) REFERENCES `dte_dispatch_guide_drafts` (`id`),
  ADD CONSTRAINT `dte_guide_attempts_ibfk_4` FOREIGN KEY (`review_id`) REFERENCES `dte_tax_reviews` (`id`),
  ADD CONSTRAINT `dte_guide_attempts_ibfk_5` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_guide_queries`
--
ALTER TABLE `dte_guide_queries`
  ADD CONSTRAINT `dte_guide_queries_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_guide_queries_ibfk_2` FOREIGN KEY (`attempt_id`) REFERENCES `dte_guide_attempts` (`id`),
  ADD CONSTRAINT `dte_guide_queries_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_guide_reconciliations`
--
ALTER TABLE `dte_guide_reconciliations`
  ADD CONSTRAINT `dte_guide_reconciliations_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_guide_reconciliations_ibfk_2` FOREIGN KEY (`attempt_id`) REFERENCES `dte_guide_attempts` (`id`),
  ADD CONSTRAINT `dte_guide_reconciliations_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_lab_attempts`
--
ALTER TABLE `dte_lab_attempts`
  ADD CONSTRAINT `dte_lab_attempts_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_lab_attempts_ibfk_2` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `dte_lab_attempts_ibfk_3` FOREIGN KEY (`reference_id`) REFERENCES `dte_lab_attempts` (`id`);

--
-- Filtros para la tabla `dte_lab_queries`
--
ALTER TABLE `dte_lab_queries`
  ADD CONSTRAINT `dte_lab_queries_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_lab_queries_ibfk_2` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `dte_lab_queries_ibfk_3` FOREIGN KEY (`attempt_id`) REFERENCES `dte_lab_attempts` (`id`);

--
-- Filtros para la tabla `dte_nc_attempts`
--
ALTER TABLE `dte_nc_attempts`
  ADD CONSTRAINT `dte_nc_attempts_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_nc_attempts_ibfk_2` FOREIGN KEY (`original_id`) REFERENCES `dte_original_documents` (`id`),
  ADD CONSTRAINT `dte_nc_attempts_ibfk_3` FOREIGN KEY (`draft_id`) REFERENCES `dte_credit_note_drafts` (`id`),
  ADD CONSTRAINT `dte_nc_attempts_ibfk_4` FOREIGN KEY (`verification_id`) REFERENCES `dte_original_verifications` (`id`),
  ADD CONSTRAINT `dte_nc_attempts_ibfk_5` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_nc_queries`
--
ALTER TABLE `dte_nc_queries`
  ADD CONSTRAINT `dte_nc_queries_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_nc_queries_ibfk_2` FOREIGN KEY (`attempt_id`) REFERENCES `dte_nc_attempts` (`id`),
  ADD CONSTRAINT `dte_nc_queries_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_nc_reconciliations`
--
ALTER TABLE `dte_nc_reconciliations`
  ADD CONSTRAINT `dte_nc_reconciliations_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_nc_reconciliations_ibfk_2` FOREIGN KEY (`attempt_id`) REFERENCES `dte_nc_attempts` (`id`),
  ADD CONSTRAINT `dte_nc_reconciliations_ibfk_3` FOREIGN KEY (`external_id`) REFERENCES `dte_external_credit_notes` (`id`),
  ADD CONSTRAINT `dte_nc_reconciliations_ibfk_4` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_nd_attempts`
--
ALTER TABLE `dte_nd_attempts`
  ADD CONSTRAINT `dte_nd_attempts_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_nd_attempts_ibfk_2` FOREIGN KEY (`original_id`) REFERENCES `dte_original_documents` (`id`),
  ADD CONSTRAINT `dte_nd_attempts_ibfk_3` FOREIGN KEY (`draft_id`) REFERENCES `dte_debit_note_drafts` (`id`),
  ADD CONSTRAINT `dte_nd_attempts_ibfk_4` FOREIGN KEY (`verification_id`) REFERENCES `dte_original_verifications` (`id`),
  ADD CONSTRAINT `dte_nd_attempts_ibfk_5` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_nd_queries`
--
ALTER TABLE `dte_nd_queries`
  ADD CONSTRAINT `dte_nd_queries_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_nd_queries_ibfk_2` FOREIGN KEY (`attempt_id`) REFERENCES `dte_nd_attempts` (`id`),
  ADD CONSTRAINT `dte_nd_queries_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_nd_reconciliations`
--
ALTER TABLE `dte_nd_reconciliations`
  ADD CONSTRAINT `dte_nd_reconciliations_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_nd_reconciliations_ibfk_2` FOREIGN KEY (`attempt_id`) REFERENCES `dte_nd_attempts` (`id`),
  ADD CONSTRAINT `dte_nd_reconciliations_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_original_documents`
--
ALTER TABLE `dte_original_documents`
  ADD CONSTRAINT `dte_original_documents_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_original_documents_ibfk_2` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `dte_original_documents_ibfk_3` FOREIGN KEY (`draft_id`) REFERENCES `dte_documents` (`id`),
  ADD CONSTRAINT `dte_original_documents_ibfk_4` FOREIGN KEY (`review_id`) REFERENCES `dte_tax_reviews` (`id`),
  ADD CONSTRAINT `dte_original_documents_ibfk_5` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_original_verifications`
--
ALTER TABLE `dte_original_verifications`
  ADD CONSTRAINT `dte_original_verifications_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_original_verifications_ibfk_2` FOREIGN KEY (`original_id`) REFERENCES `dte_original_documents` (`id`),
  ADD CONSTRAINT `dte_original_verifications_ibfk_3` FOREIGN KEY (`previous_id`) REFERENCES `dte_original_verifications` (`id`),
  ADD CONSTRAINT `dte_original_verifications_ibfk_4` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_payment_policies`
--
ALTER TABLE `dte_payment_policies`
  ADD CONSTRAINT `dte_payment_policies_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_payment_policies_ibfk_2` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_retry_decisions`
--
ALTER TABLE `dte_retry_decisions`
  ADD CONSTRAINT `dte_retry_decisions_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_retry_decisions_ibfk_2` FOREIGN KEY (`retry_id`) REFERENCES `dte_retry_requests` (`id`),
  ADD CONSTRAINT `dte_retry_decisions_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_retry_requests`
--
ALTER TABLE `dte_retry_requests`
  ADD CONSTRAINT `dte_retry_requests_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_retry_requests_ibfk_2` FOREIGN KEY (`review_id`) REFERENCES `dte_attempt_reviews` (`id`),
  ADD CONSTRAINT `dte_retry_requests_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_review_associations`
--
ALTER TABLE `dte_review_associations`
  ADD CONSTRAINT `dte_review_associations_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_review_associations_ibfk_2` FOREIGN KEY (`check_id`) REFERENCES `dte_review_folio_checks` (`id`),
  ADD CONSTRAINT `dte_review_associations_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_review_folio_checks`
--
ALTER TABLE `dte_review_folio_checks`
  ADD CONSTRAINT `dte_review_folio_checks_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_review_folio_checks_ibfk_2` FOREIGN KEY (`review_id`) REFERENCES `dte_attempt_reviews` (`id`),
  ADD CONSTRAINT `dte_review_folio_checks_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_sale_test_attempts`
--
ALTER TABLE `dte_sale_test_attempts`
  ADD CONSTRAINT `dte_sale_test_attempts_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_sale_test_attempts_ibfk_2` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `dte_sale_test_attempts_ibfk_3` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `dte_sale_test_attempts_ibfk_4` FOREIGN KEY (`reference_id`) REFERENCES `dte_sale_test_attempts` (`id`);

--
-- Filtros para la tabla `dte_sandbox_attempts`
--
ALTER TABLE `dte_sandbox_attempts`
  ADD CONSTRAINT `dte_sandbox_attempts_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_sandbox_attempts_ibfk_2` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_sandbox_files`
--
ALTER TABLE `dte_sandbox_files`
  ADD CONSTRAINT `dte_sandbox_files_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_sandbox_files_ibfk_2` FOREIGN KEY (`attempt_id`) REFERENCES `dte_sandbox_attempts` (`id`),
  ADD CONSTRAINT `dte_sandbox_files_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_sandbox_queries`
--
ALTER TABLE `dte_sandbox_queries`
  ADD CONSTRAINT `dte_sandbox_queries_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `dte_sandbox_queries_ibfk_2` FOREIGN KEY (`attempt_id`) REFERENCES `dte_sandbox_attempts` (`id`),
  ADD CONSTRAINT `dte_sandbox_queries_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `dte_tax_reviews`
--
ALTER TABLE `dte_tax_reviews`
  ADD CONSTRAINT `fk_dte_tax_review_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_dte_tax_review_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_dte_tax_review_document` FOREIGN KEY (`document_id`) REFERENCES `dte_documents` (`id`);

--
-- Filtros para la tabla `goods_receipts`
--
ALTER TABLE `goods_receipts`
  ADD CONSTRAINT `fk_receipts_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_receipts_user` FOREIGN KEY (`entered_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `goods_receipt_items`
--
ALTER TABLE `goods_receipt_items`
  ADD CONSTRAINT `fk_gr_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_gr_items_receipt` FOREIGN KEY (`receipt_id`) REFERENCES `goods_receipts` (`id`);

--
-- Filtros para la tabla `habitual_clients`
--
ALTER TABLE `habitual_clients`
  ADD CONSTRAINT `fk_habitual_clients_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `manufacturers`
--
ALTER TABLE `manufacturers`
  ADD CONSTRAINT `fk_manufacturer_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `monthly_collection_closures`
--
ALTER TABLE `monthly_collection_closures`
  ADD CONSTRAINT `monthly_collection_closures_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `monthly_collection_closures_ibfk_2` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `monthly_collection_reopenings`
--
ALTER TABLE `monthly_collection_reopenings`
  ADD CONSTRAINT `monthly_collection_reopenings_ibfk_1` FOREIGN KEY (`closure_id`) REFERENCES `monthly_collection_closures` (`id`),
  ADD CONSTRAINT `monthly_collection_reopenings_ibfk_2` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `monthly_collection_reopenings_ibfk_3` FOREIGN KEY (`reopened_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `onesignal_push_subscriptions`
--
ALTER TABLE `onesignal_push_subscriptions`
  ADD CONSTRAINT `fk_tito_push_admin` FOREIGN KEY (`admin_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_tito_push_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `platform_business_creations`
--
ALTER TABLE `platform_business_creations`
  ADD CONSTRAINT `fk_platform_created_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_platform_created_user` FOREIGN KEY (`admin_user_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `pos_client_requests`
--
ALTER TABLE `pos_client_requests`
  ADD CONSTRAINT `fk_pos_client_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_pos_client_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_pos_client_client` FOREIGN KEY (`client_id`) REFERENCES `habitual_clients` (`id`),
  ADD CONSTRAINT `fk_pos_client_session` FOREIGN KEY (`cash_session_id`) REFERENCES `cash_sessions` (`id`),
  ADD CONSTRAINT `fk_pos_client_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- Filtros para la tabla `pos_staff_events`
--
ALTER TABLE `pos_staff_events`
  ADD CONSTRAINT `fk_pos_event_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_pos_event_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `pos_staff_permissions`
--
ALTER TABLE `pos_staff_permissions`
  ADD CONSTRAINT `fk_pos_perm_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_pos_perm_updater` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_pos_perm_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `pos_staff_permission_changes`
--
ALTER TABLE `pos_staff_permission_changes`
  ADD CONSTRAINT `fk_pos_change_actor` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_pos_change_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_pos_change_user` FOREIGN KEY (`target_user_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `pos_terminals`
--
ALTER TABLE `pos_terminals`
  ADD CONSTRAINT `fk_pos_terminal_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_pos_terminal_user` FOREIGN KEY (`activated_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_pos_terminal_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- Filtros para la tabla `pos_terminal_pairings`
--
ALTER TABLE `pos_terminal_pairings`
  ADD CONSTRAINT `fk_terminal_pairing_actor` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_terminal_pairing_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_terminal_pairing_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- Filtros para la tabla `pos_terminal_policy`
--
ALTER TABLE `pos_terminal_policy`
  ADD CONSTRAINT `fk_terminal_policy_actor` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_terminal_policy_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_product_category_scope` FOREIGN KEY (`business_id`,`category_id`) REFERENCES `product_categories` (`business_id`, `id`),
  ADD CONSTRAINT `fk_products_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `product_categories`
--
ALTER TABLE `product_categories`
  ADD CONSTRAINT `fk_product_category_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `product_changes`
--
ALTER TABLE `product_changes`
  ADD CONSTRAINT `fk_product_changes_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_product_changes_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_product_changes_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `product_commercial_prices`
--
ALTER TABLE `product_commercial_prices`
  ADD CONSTRAINT `product_commercial_prices_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `product_commercial_prices_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `product_commercial_prices_ibfk_3` FOREIGN KEY (`uf_rate_id`) REFERENCES `business_uf_rates` (`id`),
  ADD CONSTRAINT `product_commercial_prices_ibfk_4` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `product_creation_audit`
--
ALTER TABLE `product_creation_audit`
  ADD CONSTRAINT `fk_creation_author` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_creation_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_creation_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Filtros para la tabla `product_import_chunks`
--
ALTER TABLE `product_import_chunks`
  ADD CONSTRAINT `fk_import_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_import_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `product_origins`
--
ALTER TABLE `product_origins`
  ADD CONSTRAINT `fk_origin_brand` FOREIGN KEY (`business_id`,`brand_id`) REFERENCES `brands` (`business_id`, `id`),
  ADD CONSTRAINT `fk_origin_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_origin_manufacturer` FOREIGN KEY (`business_id`,`manufacturer_id`) REFERENCES `manufacturers` (`business_id`, `id`),
  ADD CONSTRAINT `fk_origin_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Filtros para la tabla `product_price_drafts`
--
ALTER TABLE `product_price_drafts`
  ADD CONSTRAINT `product_price_drafts_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `product_price_drafts_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `product_price_drafts_ibfk_3` FOREIGN KEY (`uf_rate_id`) REFERENCES `business_uf_rates` (`id`),
  ADD CONSTRAINT `product_price_drafts_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `product_suppliers`
--
ALTER TABLE `product_suppliers`
  ADD CONSTRAINT `fk_product_supplier_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_product_supplier_supplier` FOREIGN KEY (`business_id`,`supplier_id`) REFERENCES `suppliers` (`business_id`, `id`);

--
-- Filtros para la tabla `product_tax_versions`
--
ALTER TABLE `product_tax_versions`
  ADD CONSTRAINT `fk_product_tax_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_product_tax_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_product_tax_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Filtros para la tabla `qa_incidents`
--
ALTER TABLE `qa_incidents`
  ADD CONSTRAINT `qa_incidents_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `qa_incidents_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `qa_incident_events`
--
ALTER TABLE `qa_incident_events`
  ADD CONSTRAINT `qa_incident_events_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `qa_incident_events_ibfk_2` FOREIGN KEY (`incident_id`) REFERENCES `qa_incidents` (`id`),
  ADD CONSTRAINT `qa_incident_events_ibfk_3` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `quotes`
--
ALTER TABLE `quotes`
  ADD CONSTRAINT `fk_quotes_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_quotes_sale` FOREIGN KEY (`converted_sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `fk_quotes_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `quote_advance_movements`
--
ALTER TABLE `quote_advance_movements`
  ADD CONSTRAINT `fk_quote_advance_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_quote_advance_client` FOREIGN KEY (`client_id`) REFERENCES `habitual_clients` (`id`),
  ADD CONSTRAINT `fk_quote_advance_quote` FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`),
  ADD CONSTRAINT `fk_quote_advance_session` FOREIGN KEY (`cash_session_id`) REFERENCES `cash_sessions` (`id`);

--
-- Filtros para la tabla `quote_advance_uf_snapshots`
--
ALTER TABLE `quote_advance_uf_snapshots`
  ADD CONSTRAINT `quote_advance_uf_snapshots_ibfk_1` FOREIGN KEY (`movement_id`) REFERENCES `quote_advance_movements` (`id`),
  ADD CONSTRAINT `quote_advance_uf_snapshots_ibfk_2` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `quote_advance_uf_snapshots_ibfk_3` FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`),
  ADD CONSTRAINT `quote_advance_uf_snapshots_ibfk_4` FOREIGN KEY (`quote_version_id`) REFERENCES `quote_commercial_versions` (`id`),
  ADD CONSTRAINT `quote_advance_uf_snapshots_ibfk_5` FOREIGN KEY (`uf_rate_id`) REFERENCES `business_uf_rates` (`id`),
  ADD CONSTRAINT `quote_advance_uf_snapshots_ibfk_6` FOREIGN KEY (`reverses_movement_id`) REFERENCES `quote_advance_uf_snapshots` (`movement_id`);

--
-- Filtros para la tabla `quote_commercial_versions`
--
ALTER TABLE `quote_commercial_versions`
  ADD CONSTRAINT `quote_commercial_versions_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `quote_commercial_versions_ibfk_2` FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`),
  ADD CONSTRAINT `quote_commercial_versions_ibfk_3` FOREIGN KEY (`uf_rate_id`) REFERENCES `business_uf_rates` (`id`),
  ADD CONSTRAINT `quote_commercial_versions_ibfk_4` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `quote_dispatches`
--
ALTER TABLE `quote_dispatches`
  ADD CONSTRAINT `fk_qdispatch_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_qdispatch_quote` FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`),
  ADD CONSTRAINT `fk_qdispatch_res` FOREIGN KEY (`business_id`,`reservation_id`) REFERENCES `serial_reservations` (`business_id`, `id`),
  ADD CONSTRAINT `fk_qdispatch_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`);

--
-- Filtros para la tabla `quote_events`
--
ALTER TABLE `quote_events`
  ADD CONSTRAINT `fk_quote_events_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_quote_events_quote` FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`);

--
-- Filtros para la tabla `quote_followups`
--
ALTER TABLE `quote_followups`
  ADD CONSTRAINT `fk_followup_assignee` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_followup_client` FOREIGN KEY (`client_id`) REFERENCES `habitual_clients` (`id`),
  ADD CONSTRAINT `fk_followup_closer` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_followup_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_followup_quote` FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`);

--
-- Filtros para la tabla `quote_items`
--
ALTER TABLE `quote_items`
  ADD CONSTRAINT `fk_quote_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_quote_items_quote` FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`);

--
-- Filtros para la tabla `receipt_supplier_codes`
--
ALTER TABLE `receipt_supplier_codes`
  ADD CONSTRAINT `receipt_supplier_codes_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `receipt_supplier_codes_ibfk_2` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  ADD CONSTRAINT `receipt_supplier_codes_ibfk_3` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Filtros para la tabla `receipt_supplier_snapshots`
--
ALTER TABLE `receipt_supplier_snapshots`
  ADD CONSTRAINT `fk_receipt_supplier_catalog` FOREIGN KEY (`business_id`,`supplier_id`) REFERENCES `suppliers` (`business_id`, `id`),
  ADD CONSTRAINT `fk_receipt_supplier_receipt` FOREIGN KEY (`receipt_id`) REFERENCES `goods_receipts` (`id`);

--
-- Filtros para la tabla `receipt_warehouse_snapshots`
--
ALTER TABLE `receipt_warehouse_snapshots`
  ADD CONSTRAINT `fk_receipt_location_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_receipt_location_receipt` FOREIGN KEY (`receipt_id`) REFERENCES `goods_receipts` (`id`),
  ADD CONSTRAINT `fk_receipt_location_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- Filtros para la tabla `receipt_xml_sources`
--
ALTER TABLE `receipt_xml_sources`
  ADD CONSTRAINT `receipt_xml_sources_ibfk_1` FOREIGN KEY (`receipt_id`) REFERENCES `goods_receipts` (`id`),
  ADD CONSTRAINT `receipt_xml_sources_ibfk_2` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `remote_discount_requests`
--
ALTER TABLE `remote_discount_requests`
  ADD CONSTRAINT `fk_rd_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_rd_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_rd_sale` FOREIGN KEY (`used_sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `fk_rd_supervisor` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `replacement_coverage_events`
--
ALTER TABLE `replacement_coverage_events`
  ADD CONSTRAINT `fk_repl_cov_exchange` FOREIGN KEY (`exchange_id`) REFERENCES `warranty_free_exchanges` (`id`);

--
-- Filtros para la tabla `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `fk_sales_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_sales_cash_session` FOREIGN KEY (`business_id`,`cash_session_id`) REFERENCES `cash_sessions` (`business_id`, `id`),
  ADD CONSTRAINT `fk_sales_user` FOREIGN KEY (`sold_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_sales_voided_by` FOREIGN KEY (`voided_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_sales_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- Filtros para la tabla `sales_points`
--
ALTER TABLE `sales_points`
  ADD CONSTRAINT `fk_sales_point_branch` FOREIGN KEY (`business_id`,`branch_id`) REFERENCES `branches` (`business_id`, `id`);

--
-- Filtros para la tabla `sales_point_terminals`
--
ALTER TABLE `sales_point_terminals`
  ADD CONSTRAINT `fk_sales_point_mapping` FOREIGN KEY (`business_id`,`sales_point_id`) REFERENCES `sales_points` (`business_id`, `id`),
  ADD CONSTRAINT `fk_sales_point_terminal` FOREIGN KEY (`terminal_id`) REFERENCES `pos_terminals` (`id`);

--
-- Filtros para la tabla `sale_commercial_snapshots`
--
ALTER TABLE `sale_commercial_snapshots`
  ADD CONSTRAINT `sale_commercial_snapshots_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `sale_commercial_snapshots_ibfk_2` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `sale_commercial_snapshots_ibfk_3` FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`),
  ADD CONSTRAINT `sale_commercial_snapshots_ibfk_4` FOREIGN KEY (`quote_version_id`) REFERENCES `quote_commercial_versions` (`id`),
  ADD CONSTRAINT `sale_commercial_snapshots_ibfk_5` FOREIGN KEY (`uf_rate_id`) REFERENCES `business_uf_rates` (`id`),
  ADD CONSTRAINT `sale_commercial_snapshots_ibfk_6` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `sale_commission_snapshots`
--
ALTER TABLE `sale_commission_snapshots`
  ADD CONSTRAINT `fk_sale_commission_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_sale_commission_quote` FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`),
  ADD CONSTRAINT `fk_sale_commission_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `fk_sale_commission_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_sale_commission_version` FOREIGN KEY (`rate_version_id`) REFERENCES `seller_commission_history` (`id`);

--
-- Filtros para la tabla `sale_discount_approvals`
--
ALTER TABLE `sale_discount_approvals`
  ADD CONSTRAINT `fk_da_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_da_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_da_sale` FOREIGN KEY (`used_sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `fk_da_supervisor` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `fk_sale_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_sale_items_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`);

--
-- Filtros para la tabla `sale_payment_lines`
--
ALTER TABLE `sale_payment_lines`
  ADD CONSTRAINT `sale_payment_lines_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `sale_payment_lines_ibfk_2` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `sale_payment_lines_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `sale_point_snapshots`
--
ALTER TABLE `sale_point_snapshots`
  ADD CONSTRAINT `fk_sale_snapshot_branch` FOREIGN KEY (`business_id`,`branch_id`) REFERENCES `branches` (`business_id`, `id`),
  ADD CONSTRAINT `fk_sale_snapshot_point` FOREIGN KEY (`business_id`,`sales_point_id`) REFERENCES `sales_points` (`business_id`, `id`);

--
-- Filtros para la tabla `sale_refund_lines`
--
ALTER TABLE `sale_refund_lines`
  ADD CONSTRAINT `sale_refund_lines_ibfk_1` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `sale_refund_lines_ibfk_2` FOREIGN KEY (`return_id`) REFERENCES `customer_returns` (`id`),
  ADD CONSTRAINT `sale_refund_lines_ibfk_3` FOREIGN KEY (`payment_line_id`) REFERENCES `sale_payment_lines` (`id`),
  ADD CONSTRAINT `sale_refund_lines_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `sale_warranty_coverages`
--
ALTER TABLE `sale_warranty_coverages`
  ADD CONSTRAINT `fk_coverage_legacy_warranty` FOREIGN KEY (`legacy_warranty_id`) REFERENCES `unit_warranties` (`id`),
  ADD CONSTRAINT `fk_sale_warranty_line` FOREIGN KEY (`sale_item_id`) REFERENCES `sale_items` (`id`),
  ADD CONSTRAINT `fk_sale_warranty_policy` FOREIGN KEY (`policy_id`) REFERENCES `warranty_policies` (`id`),
  ADD CONSTRAINT `fk_sale_warranty_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `fk_sale_warranty_unit` FOREIGN KEY (`unit_id`) REFERENCES `serial_units` (`id`),
  ADD CONSTRAINT `fk_warranty_advance_dispatch` FOREIGN KEY (`business_id`,`advance_dispatch_id`) REFERENCES `advance_dispatches` (`business_id`, `id`);

--
-- Filtros para la tabla `seller_commission_history`
--
ALTER TABLE `seller_commission_history`
  ADD CONSTRAINT `fk_seller_commission_actor` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_seller_commission_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_seller_commission_user` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `serial_opening_batches`
--
ALTER TABLE `serial_opening_batches`
  ADD CONSTRAINT `fk_serial_opening_product` FOREIGN KEY (`business_id`,`product_id`) REFERENCES `serial_product_controls` (`business_id`, `product_id`),
  ADD CONSTRAINT `fk_serial_opening_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- Filtros para la tabla `serial_product_controls`
--
ALTER TABLE `serial_product_controls`
  ADD CONSTRAINT `fk_serial_control_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_serial_control_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Filtros para la tabla `serial_reservations`
--
ALTER TABLE `serial_reservations`
  ADD CONSTRAINT `fk_res_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_res_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `fk_res_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`),
  ADD CONSTRAINT `fk_serial_reservation_quote` FOREIGN KEY (`quote_id`) REFERENCES `quotes` (`id`);

--
-- Filtros para la tabla `serial_reservation_items`
--
ALTER TABLE `serial_reservation_items`
  ADD CONSTRAINT `fk_res_item_parent` FOREIGN KEY (`business_id`,`reservation_id`) REFERENCES `serial_reservations` (`business_id`, `id`),
  ADD CONSTRAINT `fk_res_item_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Filtros para la tabla `serial_sale_reversals`
--
ALTER TABLE `serial_sale_reversals`
  ADD CONSTRAINT `fk_serial_reversal_credit` FOREIGN KEY (`credit_adjustment_id`) REFERENCES `credit_adjustments` (`id`),
  ADD CONSTRAINT `fk_serial_reversal_return` FOREIGN KEY (`return_id`) REFERENCES `customer_returns` (`id`),
  ADD CONSTRAINT `fk_serial_reversal_sale_unit` FOREIGN KEY (`unit_id`,`sale_id`) REFERENCES `serial_sale_units` (`unit_id`, `sale_id`),
  ADD CONSTRAINT `fk_serial_reversal_wh` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- Filtros para la tabla `serial_sale_snapshots`
--
ALTER TABLE `serial_sale_snapshots`
  ADD CONSTRAINT `fk_serial_sale_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_serial_sale_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`);

--
-- Filtros para la tabla `serial_sale_units`
--
ALTER TABLE `serial_sale_units`
  ADD CONSTRAINT `fk_serial_sale_item` FOREIGN KEY (`sale_item_id`) REFERENCES `sale_items` (`id`),
  ADD CONSTRAINT `fk_serial_sale_snapshot` FOREIGN KEY (`sale_id`) REFERENCES `serial_sale_snapshots` (`sale_id`),
  ADD CONSTRAINT `fk_serial_sale_unit` FOREIGN KEY (`unit_id`) REFERENCES `serial_units` (`id`),
  ADD CONSTRAINT `fk_serial_sale_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- Filtros para la tabla `serial_units`
--
ALTER TABLE `serial_units`
  ADD CONSTRAINT `fk_serial_unit_control` FOREIGN KEY (`business_id`,`product_id`) REFERENCES `serial_product_controls` (`business_id`, `product_id`),
  ADD CONSTRAINT `fk_serial_unit_opening` FOREIGN KEY (`opening_id`) REFERENCES `serial_opening_batches` (`id`),
  ADD CONSTRAINT `fk_serial_unit_receipt` FOREIGN KEY (`receipt_id`) REFERENCES `goods_receipts` (`id`),
  ADD CONSTRAINT `fk_serial_unit_supplier` FOREIGN KEY (`business_id`,`supplier_id`) REFERENCES `suppliers` (`business_id`, `id`),
  ADD CONSTRAINT `fk_serial_unit_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- Filtros para la tabla `serial_unit_events`
--
ALTER TABLE `serial_unit_events`
  ADD CONSTRAINT `fk_serial_event_unit` FOREIGN KEY (`unit_id`) REFERENCES `serial_units` (`id`);

--
-- Filtros para la tabla `service_cases`
--
ALTER TABLE `service_cases`
  ADD CONSTRAINT `fk_service_client` FOREIGN KEY (`client_id`) REFERENCES `habitual_clients` (`id`),
  ADD CONSTRAINT `fk_service_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_service_physical_unit` FOREIGN KEY (`physical_unit_id`) REFERENCES `serial_units` (`id`),
  ADD CONSTRAINT `fk_service_prior_repair` FOREIGN KEY (`prior_repair_id`) REFERENCES `service_repair_warranties` (`id`),
  ADD CONSTRAINT `fk_service_sold` FOREIGN KEY (`unit_id`,`sale_id`) REFERENCES `serial_sale_units` (`unit_id`, `sale_id`),
  ADD CONSTRAINT `fk_service_warranty` FOREIGN KEY (`warranty_id`) REFERENCES `unit_warranties` (`id`);

--
-- Filtros para la tabla `service_case_events`
--
ALTER TABLE `service_case_events`
  ADD CONSTRAINT `fk_service_event_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_service_event_case` FOREIGN KEY (`case_id`) REFERENCES `service_cases` (`id`);

--
-- Filtros para la tabla `service_repair_warranties`
--
ALTER TABLE `service_repair_warranties`
  ADD CONSTRAINT `fk_repair_warranty_actor` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_repair_warranty_case` FOREIGN KEY (`case_id`) REFERENCES `service_cases` (`id`);

--
-- Filtros para la tabla `sessions`
--
ALTER TABLE `sessions`
  ADD CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `fk_stock_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_stock_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_stock_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `fk_stock_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `suppliers`
--
ALTER TABLE `suppliers`
  ADD CONSTRAINT `fk_supplier_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `supplier_contacts`
--
ALTER TABLE `supplier_contacts`
  ADD CONSTRAINT `fk_supplier_contact_supplier` FOREIGN KEY (`business_id`,`supplier_id`) REFERENCES `suppliers` (`business_id`, `id`);

--
-- Filtros para la tabla `unit_warranties`
--
ALTER TABLE `unit_warranties`
  ADD CONSTRAINT `fk_unit_warranty_actor` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_unit_warranty_client` FOREIGN KEY (`client_id`) REFERENCES `habitual_clients` (`id`),
  ADD CONSTRAINT `fk_unit_warranty_sold` FOREIGN KEY (`unit_id`,`sale_id`) REFERENCES `serial_sale_units` (`unit_id`, `sale_id`);

--
-- Filtros para la tabla `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_users_sales_warehouse` FOREIGN KEY (`sales_warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- Filtros para la tabla `warehouses`
--
ALTER TABLE `warehouses`
  ADD CONSTRAINT `fk_warehouses_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`);

--
-- Filtros para la tabla `warehouse_adjustments`
--
ALTER TABLE `warehouse_adjustments`
  ADD CONSTRAINT `fk_wa_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_wa_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_wa_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Filtros para la tabla `warehouse_stocks`
--
ALTER TABLE `warehouse_stocks`
  ADD CONSTRAINT `fk_wh_stock_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_wh_stock_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_wh_stock_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- Filtros para la tabla `warehouse_transfers`
--
ALTER TABLE `warehouse_transfers`
  ADD CONSTRAINT `fk_wh_transfer_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`),
  ADD CONSTRAINT `fk_wh_transfer_source` FOREIGN KEY (`source_warehouse_id`) REFERENCES `warehouses` (`id`),
  ADD CONSTRAINT `fk_wh_transfer_target` FOREIGN KEY (`target_warehouse_id`) REFERENCES `warehouses` (`id`),
  ADD CONSTRAINT `fk_wh_transfer_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `warehouse_transfer_items`
--
ALTER TABLE `warehouse_transfer_items`
  ADD CONSTRAINT `fk_wh_transfer_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_wh_transfer_items_transfer` FOREIGN KEY (`transfer_id`) REFERENCES `warehouse_transfers` (`id`);

--
-- Filtros para la tabla `warranty_coverage_events`
--
ALTER TABLE `warranty_coverage_events`
  ADD CONSTRAINT `fk_warranty_event_coverage` FOREIGN KEY (`coverage_id`) REFERENCES `sale_warranty_coverages` (`id`);

--
-- Filtros para la tabla `warranty_free_exchanges`
--
ALTER TABLE `warranty_free_exchanges`
  ADD CONSTRAINT `fk_free_exchange_case` FOREIGN KEY (`case_id`) REFERENCES `service_cases` (`id`),
  ADD CONSTRAINT `fk_free_exchange_new` FOREIGN KEY (`replacement_unit_id`) REFERENCES `serial_units` (`id`),
  ADD CONSTRAINT `fk_free_exchange_returned` FOREIGN KEY (`returned_unit_id`) REFERENCES `serial_units` (`id`),
  ADD CONSTRAINT `fk_free_exchange_root` FOREIGN KEY (`root_unit_id`,`sale_id`) REFERENCES `serial_sale_units` (`unit_id`, `sale_id`),
  ADD CONSTRAINT `fk_free_exchange_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- Filtros para la tabla `warranty_hold_events`
--
ALTER TABLE `warranty_hold_events`
  ADD CONSTRAINT `fk_hold_origin_event` FOREIGN KEY (`hold_event_id`) REFERENCES `serial_unit_events` (`id`),
  ADD CONSTRAINT `fk_hold_unit` FOREIGN KEY (`unit_id`) REFERENCES `serial_units` (`id`),
  ADD CONSTRAINT `fk_hold_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- Filtros para la tabla `warranty_policies`
--
ALTER TABLE `warranty_policies`
  ADD CONSTRAINT `fk_warranty_policy_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Filtros para la tabla `warranty_replacements`
--
ALTER TABLE `warranty_replacements`
  ADD CONSTRAINT `fk_replacement_case` FOREIGN KEY (`case_id`) REFERENCES `service_cases` (`id`),
  ADD CONSTRAINT `fk_replacement_new` FOREIGN KEY (`replacement_unit_id`,`replacement_sale_id`) REFERENCES `serial_sale_units` (`unit_id`, `sale_id`),
  ADD CONSTRAINT `fk_replacement_original` FOREIGN KEY (`original_unit_id`,`original_sale_id`) REFERENCES `serial_sale_units` (`unit_id`, `sale_id`);

--
-- Filtros para la tabla `warranty_suspensions`
--
ALTER TABLE `warranty_suspensions`
  ADD CONSTRAINT `fk_warranty_suspension_coverage` FOREIGN KEY (`coverage_id`) REFERENCES `sale_warranty_coverages` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
