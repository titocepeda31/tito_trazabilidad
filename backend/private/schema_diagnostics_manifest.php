<?php
declare(strict_types=1);
// Static, reviewed metadata; deployed by the existing PHP-only cPanel packager.
return json_decode(<<<'SCHEMA_MANIFEST'
{
  "profile": "cash88",
  "version": 1,
  "migrations": [
    {
      "id": "084",
      "file": "database/084_cash_fixed_opening_fund.sql",
      "source_sha256": "4ad82dc51f2199924fea3f8cde1efdeb078353564095a2244caff06b35b57e92",
      "requires": [],
      "tables": {
        "cash_drawers": {
          "columns": {
            "default_opening_clp": {
              "type": "bigint unsigned",
              "nullable": true,
              "auto_increment": false,
              "default": null
            },
            "opening_fund_set_by": {
              "type": "bigint unsigned",
              "nullable": true,
              "auto_increment": false,
              "default": null
            },
            "opening_fund_set_at": {
              "type": "datetime",
              "nullable": true,
              "auto_increment": false,
              "default": null
            }
          },
          "indexes": [],
          "foreign_keys": [],
          "engine": null
        },
        "cash_sessions": {
          "columns": {
            "opening_authorized_by": {
              "type": "bigint unsigned",
              "nullable": true,
              "auto_increment": false,
              "default": null
            },
            "opening_authorized_at": {
              "type": "datetime",
              "nullable": true,
              "auto_increment": false,
              "default": null
            }
          },
          "indexes": [],
          "foreign_keys": [],
          "engine": null
        }
      }
    },
    {
      "id": "085",
      "file": "database/085_cash_drawer_fund_history.sql",
      "source_sha256": "9c741d075a8941baf3391bfce193c8066c2675b7eda208b7001c0e9d23ed7446",
      "requires": [
        "084"
      ],
      "tables": {
        "cash_drawer_fund_history": {
          "columns": {
            "id": {
              "type": "bigint unsigned",
              "nullable": false,
              "auto_increment": true,
              "default": null
            },
            "business_id": {
              "type": "bigint unsigned",
              "nullable": false,
              "auto_increment": false,
              "default": null
            },
            "drawer_id": {
              "type": "bigint unsigned",
              "nullable": false,
              "auto_increment": false,
              "default": null
            },
            "previous_clp": {
              "type": "bigint unsigned",
              "nullable": true,
              "auto_increment": false,
              "default": null
            },
            "new_clp": {
              "type": "bigint unsigned",
              "nullable": false,
              "auto_increment": false,
              "default": null
            },
            "changed_by": {
              "type": "bigint unsigned",
              "nullable": false,
              "auto_increment": false,
              "default": null
            },
            "actor_email": {
              "type": "varchar(254)",
              "nullable": false,
              "auto_increment": false,
              "default": null
            },
            "reason": {
              "type": "varchar(250)",
              "nullable": false,
              "auto_increment": false,
              "default": null
            },
            "changed_at": {
              "type": "datetime",
              "nullable": false,
              "auto_increment": false,
              "default": "current_timestamp"
            }
          },
          "indexes": [
            {
              "columns": [
                "id"
              ],
              "unique": true,
              "primary": true
            },
            {
              "columns": [
                "business_id",
                "drawer_id",
                "id"
              ],
              "unique": false,
              "primary": false
            }
          ],
          "foreign_keys": [
            {
              "columns": [
                "business_id"
              ],
              "referenced_table": "businesses",
              "referenced_columns": [
                "id"
              ]
            },
            {
              "columns": [
                "drawer_id"
              ],
              "referenced_table": "cash_drawers",
              "referenced_columns": [
                "id"
              ]
            },
            {
              "columns": [
                "changed_by"
              ],
              "referenced_table": "users",
              "referenced_columns": [
                "id"
              ]
            }
          ],
          "engine": "InnoDB",
          "collation": "utf8mb4_unicode_ci"
        }
      }
    },
    {
      "id": "108",
      "file": "database/108_cash_fund_discrepancies.sql",
      "source_sha256": "ce5f2b8198ecc8ca36d3e0adccffb3d8151c128721727571345690ea14e5bc9b",
      "requires": [
        "084",
        "085"
      ],
      "tables": {
        "cash_fund_discrepancies": {
          "columns": {
            "id": {
              "type": "bigint unsigned",
              "nullable": false,
              "auto_increment": true,
              "default": null
            },
            "business_id": {
              "type": "bigint unsigned",
              "nullable": false,
              "auto_increment": false,
              "default": null
            },
            "drawer_id": {
              "type": "bigint unsigned",
              "nullable": false,
              "auto_increment": false,
              "default": null
            },
            "reported_by": {
              "type": "bigint unsigned",
              "nullable": false,
              "auto_increment": false,
              "default": null
            },
            "request_id": {
              "type": "char(36)",
              "nullable": false,
              "auto_increment": false,
              "collation": "ascii_bin",
              "default": null
            },
            "authorized_clp": {
              "type": "bigint unsigned",
              "nullable": false,
              "auto_increment": false,
              "default": null
            },
            "received_clp": {
              "type": "bigint unsigned",
              "nullable": false,
              "auto_increment": false,
              "default": null
            },
            "fund_set_at": {
              "type": "datetime",
              "nullable": false,
              "auto_increment": false,
              "default": null
            },
            "reason": {
              "type": "varchar(250)",
              "nullable": false,
              "auto_increment": false,
              "default": null
            },
            "status": {
              "type": "enum('pending','resolved')",
              "nullable": false,
              "auto_increment": false,
              "default": "pending"
            },
            "created_at": {
              "type": "datetime",
              "nullable": false,
              "auto_increment": false,
              "default": "current_timestamp"
            },
            "resolved_by": {
              "type": "bigint unsigned",
              "nullable": true,
              "auto_increment": false,
              "default": null
            },
            "resolved_at": {
              "type": "datetime",
              "nullable": true,
              "auto_increment": false,
              "default": null
            },
            "resolution_note": {
              "type": "varchar(250)",
              "nullable": true,
              "auto_increment": false,
              "default": null
            },
            "resolved_fund_clp": {
              "type": "bigint unsigned",
              "nullable": true,
              "auto_increment": false,
              "default": null
            },
            "resolved_fund_set_at": {
              "type": "datetime",
              "nullable": true,
              "auto_increment": false,
              "default": null
            }
          },
          "indexes": [
            {
              "columns": [
                "id"
              ],
              "unique": true,
              "primary": true
            },
            {
              "columns": [
                "business_id",
                "request_id"
              ],
              "unique": true,
              "primary": false
            },
            {
              "columns": [
                "business_id",
                "drawer_id",
                "status"
              ],
              "unique": false,
              "primary": false
            },
            {
              "columns": [
                "business_id",
                "status",
                "id"
              ],
              "unique": false,
              "primary": false
            }
          ],
          "foreign_keys": [
            {
              "columns": [
                "business_id"
              ],
              "referenced_table": "businesses",
              "referenced_columns": [
                "id"
              ]
            },
            {
              "columns": [
                "drawer_id"
              ],
              "referenced_table": "cash_drawers",
              "referenced_columns": [
                "id"
              ]
            },
            {
              "columns": [
                "reported_by"
              ],
              "referenced_table": "users",
              "referenced_columns": [
                "id"
              ]
            },
            {
              "columns": [
                "resolved_by"
              ],
              "referenced_table": "users",
              "referenced_columns": [
                "id"
              ]
            }
          ],
          "engine": "InnoDB",
          "collation": "utf8mb4_unicode_ci"
        }
      }
    }
  ]
}
SCHEMA_MANIFEST, true, 32, JSON_THROW_ON_ERROR);
