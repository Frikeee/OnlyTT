<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('car_id')->constrained('cars')->restrictOnDelete();

            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->enum('status', ['planned','approved','completed','cancelled'])->default('planned');
            $table->timestamps();

            $table->index('employee_id', 'trips_employee_idx');

            $table->index(['car_id','starts_at','ends_at','status'], 'trips_car_time_idx');
            $table->index(['employee_id','starts_at','ends_at','status'], 'trips_employee_time_idx');
        });

        DB::statement("ALTER TABLE trips ADD CONSTRAINT trip_time_ok CHECK (starts_at < ends_at)");

        DB::unprepared("
        CREATE TRIGGER trg_trips_no_overlap_insert
        BEFORE INSERT ON trips
        FOR EACH ROW
        BEGIN
            DECLARE v INT DEFAULT 0;
            IF NEW.starts_at >= NEW.ends_at THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'starts_at must be < ends_at';
            END IF;

            IF NEW.status IN ('planned','approved') THEN

                SELECT COUNT(*) INTO v
                FROM trips t
                WHERE t.car_id = NEW.car_id
                  AND t.status IN ('planned','approved')
                  AND NOT (t.ends_at <= NEW.starts_at OR t.starts_at >= NEW.ends_at)
                LIMIT 1;
                IF v > 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Car already booked in this interval';
                END IF;

                SELECT COUNT(*) INTO v
                FROM trips t
                WHERE t.employee_id = NEW.employee_id
                  AND t.status IN ('planned','approved')
                  AND NOT (t.ends_at <= NEW.starts_at OR t.starts_at >= NEW.ends_at)
                LIMIT 1;
                IF v > 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Employee already has an active trip in this interval';
                END IF;

            END IF;
        END
        ");

        // На UPDATE: те же проверки, исключая текущую запись
        DB::unprepared("
        CREATE TRIGGER trg_trips_no_overlap_update
        BEFORE UPDATE ON trips
        FOR EACH ROW
        BEGIN
            DECLARE v INT DEFAULT 0;
            IF NEW.starts_at >= NEW.ends_at THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'starts_at must be < ends_at';
            END IF;

            IF NEW.status IN ('planned','approved') THEN

                SELECT COUNT(*) INTO v
                FROM trips t
                WHERE t.id <> NEW.id
                  AND t.car_id = NEW.car_id
                  AND t.status IN ('planned','approved')
                  AND NOT (t.ends_at <= NEW.starts_at OR t.starts_at >= NEW.ends_at)
                LIMIT 1;
                IF v > 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Car already booked in this interval';
                END IF;

                SELECT COUNT(*) INTO v
                FROM trips t
                WHERE t.id <> NEW.id
                  AND t.employee_id = NEW.employee_id
                  AND t.status IN ('planned','approved')
                  AND NOT (t.ends_at <= NEW.starts_at OR t.starts_at >= NEW.ends_at)
                LIMIT 1;
                IF v > 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Employee already has an active trip in this interval';
                END IF;
            END IF;
        END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
