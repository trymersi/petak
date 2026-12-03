<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Geometri ditulis dengan SQL langsung: Blueprint Laravel belum punya tipe PostGIS dengan SRID + GENERATED.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        CREATE EXTENSION IF NOT EXISTS postgis;

        CREATE TABLE parcels (
          id                 char(26) PRIMARY KEY,
          owner_id           char(26) NOT NULL REFERENCES users(id),
          name               varchar(120),
          geom               geometry(MultiPolygon, 4326) NOT NULL,
          centroid           geometry(Point, 4326) GENERATED ALWAYS AS (ST_PointOnSurface(geom)) STORED,
          area_m2            numeric(14,2) NOT NULL,
          perimeter_m        numeric(12,2) NOT NULL,
          source             varchar(10) NOT NULL,          -- drawn|gps|kml|import
          verification_level smallint NOT NULL DEFAULT 0,   -- 0 digambar, 1 GPS, 2 cocok dokumen
          geom_hash          char(64) NOT NULL,
          deleted_at         timestamptz,
          created_at         timestamptz NOT NULL DEFAULT now(),
          updated_at         timestamptz NOT NULL DEFAULT now(),
          CONSTRAINT parcels_valid CHECK (ST_IsValid(geom))
        );
        CREATE INDEX parcels_geom_gix ON parcels USING gist (geom);
        CREATE INDEX parcels_owner_idx ON parcels (owner_id);

        CREATE TABLE risk_checks (
          id            char(26) PRIMARY KEY,
          parcel_id     char(26) NOT NULL REFERENCES parcels(id),
          requested_by  char(26) NOT NULL REFERENCES users(id),
          status        varchar(10) NOT NULL DEFAULT 'queued', -- queued|running|done|partial|failed
          label         varchar(10),                           -- green|yellow|red
          headline      text,
          data_versions jsonb NOT NULL DEFAULT '{}',
          rules_version varchar(10) NOT NULL,
          geom_snapshot geometry(MultiPolygon, 4326) NOT NULL,
          started_at    timestamptz,
          finished_at   timestamptz,
          created_at    timestamptz NOT NULL DEFAULT now(),
          updated_at    timestamptz NOT NULL DEFAULT now()
        );
        CREATE INDEX risk_checks_parcel_idx ON risk_checks (parcel_id, created_at DESC);

        CREATE TABLE risk_findings (
          id            char(26) PRIMARY KEY,
          risk_check_id char(26) NOT NULL REFERENCES risk_checks(id) ON DELETE CASCADE,
          layer         varchar(20) NOT NULL,   -- kawasan_hutan|pippib|deforestasi|titik_api
          status        varchar(12) NOT NULL,   -- ok|unavailable
          result        varchar(20),            -- clear|near|overlap
          overlap_m2    numeric(14,2),
          overlap_pct   numeric(5,2),
          distance_m    numeric(10,2),
          detail        jsonb,
          source        text,
          fetched_at    timestamptz
        );

        -- Arsip titik api NASA FIRMS (VIIRS S-NPP), diimpor per tahun lewat `php artisan firms:import`.
        CREATE TABLE hotspots (
          id          bigserial PRIMARY KEY,
          geom        geometry(Point, 4326) NOT NULL,
          acquired_on date NOT NULL,
          confidence  varchar(4),
          frp         numeric(8,2),
          source      varchar(20) NOT NULL,
          UNIQUE (source, acquired_on, geom)
        );
        CREATE INDEX hotspots_geom_gix ON hotspots USING gist (geom);
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS hotspots, risk_findings, risk_checks, parcels');
    }
};
