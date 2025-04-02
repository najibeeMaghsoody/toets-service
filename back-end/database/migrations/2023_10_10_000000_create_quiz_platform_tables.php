<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateQuizPlatformTables extends Migration
{
    public function up()
    {
        Schema::create('exam', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->foreignId('teacher_id')->constrained('users')->onDelete('cascade');
        });

        Schema::create('section', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exam')->onDelete('cascade');
            $table->string('title');
            $table->boolean('starts_on_new_page')->default(false);
        });

        Schema::create('question', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exam')->onDelete('cascade');
            $table->foreignId('section_id')->nullable()->constrained('section')->onDelete('set null');
            $table->text('text');
            $table->integer('order_index');
        });

        Schema::create('answeroption', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('question')->onDelete('cascade');
            $table->text('text');
            $table->boolean('is_correct');
        });

        Schema::create('user_group', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        Schema::create('examassignment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exam')->onDelete('cascade');
            $table->foreignId('group_id')->nullable()->constrained('user_group')->onDelete('cascade');
            $table->foreignId('student_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->enum('status', ['Planned', 'To Do', 'In Progress', 'Finished'])->default('Planned');
            $table->integer('progress')->default(0);
            $table->dateTime('start_time')->nullable();
            $table->dateTime('end_time')->nullable();
            $table->integer('max_allowed_mistakes')->nullable();
        });

        Schema::create('examattempt', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('exam_id')->constrained('exam')->onDelete('cascade');
            $table->decimal('score', 5, 2)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->boolean('is_retake')->default(false);
        });

        Schema::create('studentGroup', function (Blueprint $table) {
            $table->foreignId('group_id')->nullable()->constrained('user_group')->onDelete('set null');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->primary('user_id');
        });

        Schema::create('studentanswer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('examattempt')->onDelete('cascade');
            $table->foreignId('question_id')->constrained('question')->onDelete('cascade');
            $table->foreignId('answer_option_id')->nullable()->constrained('answeroption')->onDelete('set null');
            $table->boolean('is_correct')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('studentanswer');
        Schema::dropIfExists('studentGroup');
        Schema::dropIfExists('examattempt');
        Schema::dropIfExists('examassignment');
        Schema::dropIfExists('user_group');
        Schema::dropIfExists('answeroption');
        Schema::dropIfExists('question');
        Schema::dropIfExists('section');
        Schema::dropIfExists('exam');
        Schema::dropIfExists('users');
    }
}
