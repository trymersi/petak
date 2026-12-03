<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        CREATE TABLE listings (
          id              char(26) PRIMARY KEY,
          parcel_id       char(26) NOT NULL REFERENCES parcels(id),
          seller_id       char(26) NOT NULL REFERENCES users(id),
          slug            varchar(160) NOT NULL UNIQUE,
          share_code      varchar(10) NOT NULL UNIQUE,
          status          varchar(12) NOT NULL DEFAULT 'draft', -- draft|in_review|live|sold|expired|removed
          title           varchar(160) NOT NULL,
          description     text,
          location_text   varchar(120) NOT NULL,                -- "Tapung, Kampar" (diisi penjual)
          price_idr       bigint NOT NULL CHECK (price_idr > 0),
          price_per_ha    bigint NOT NULL,
          negotiable      boolean NOT NULL DEFAULT true,
          land_use        varchar(20) NOT NULL,                 -- sawit|karet|kosong|campuran|lain
          plant_year      smallint,
          trees_count     integer,
          yield_kg_month  integer,
          doc_type        varchar(10) NOT NULL,                 -- SHM|SKGR|SKT|AJB|lain
          road_access     varchar(20),                          -- aspal|tanah|sungai|tidak_ada
          published_at    timestamptz,
          expires_at      timestamptz,
          removed_reason  text,
          views_count     integer NOT NULL DEFAULT 0,
          wa_clicks_count integer NOT NULL DEFAULT 0,
          created_at      timestamptz NOT NULL DEFAULT now(),
          updated_at      timestamptz NOT NULL DEFAULT now()
        );
        CREATE INDEX listings_status_idx ON listings (status, published_at DESC);
        CREATE INDEX listings_seller_idx ON listings (seller_id);
        -- Satu iklan aktif per petak.
        CREATE UNIQUE INDEX listings_one_active_per_parcel ON listings (parcel_id) WHERE status IN ('draft', 'in_review', 'live');

        CREATE TABLE listing_photos (
          id              char(26) PRIMARY KEY,
          listing_id      char(26) NOT NULL REFERENCES listings(id) ON DELETE CASCADE,
          path            text NOT NULL,
          position        smallint NOT NULL,
          geom            geometry(Point, 4326),
          inside_parcel   boolean,
          taken_at        timestamptz,
          created_at      timestamptz NOT NULL DEFAULT now()
        );

        CREATE TABLE parcel_overlaps (
          parcel_a    char(26) NOT NULL REFERENCES parcels(id),
          parcel_b    char(26) NOT NULL REFERENCES parcels(id),
          overlap_m2  numeric(14,2) NOT NULL,
          overlap_pct numeric(5,2) NOT NULL,              -- terhadap petak yang lebih kecil
          status      varchar(12) NOT NULL DEFAULT 'open', -- open|benign|actioned
          detected_at timestamptz NOT NULL DEFAULT now(),
          PRIMARY KEY (parcel_a, parcel_b),
          CHECK (parcel_a < parcel_b)
        );

        CREATE TABLE abuse_reports (
          id          char(26) PRIMARY KEY,
          listing_id  char(26) NOT NULL REFERENCES listings(id),
          reporter_id char(26) REFERENCES users(id),
          reason      varchar(30) NOT NULL,                -- penipuan|bukan_pemilik|data_salah|terjual|lain
          note        text,
          status      varchar(12) NOT NULL DEFAULT 'open', -- open|resolved|rejected
          handled_by  char(26) REFERENCES users(id),
          created_at  timestamptz NOT NULL DEFAULT now(),
          updated_at  timestamptz NOT NULL DEFAULT now()
        );

        CREATE TABLE audit_logs (
          id           bigserial PRIMARY KEY,
          actor_id     char(26),
          action       varchar(60) NOT NULL,
          subject_type varchar(40),
          subject_id   char(26),
          changes      jsonb,
          ip           inet,
          created_at   timestamptz NOT NULL DEFAULT now()
        );
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS audit_logs, abuse_reports, parcel_overlaps, listing_photos, listings');
    }
};
