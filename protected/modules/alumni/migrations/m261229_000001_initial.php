<?php

use humhub\components\Migration;

/**
 * Creates the Phase 1 Alumni module tables.
 *
 * No HumHub core table is altered. All foreign keys only reference existing
 * core records (user, space) from the module's own tables.
 */
class m261229_000001_initial extends Migration
{
    public function safeUp()
    {
        $tableOptions = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->createTable('alumni_department', [
            'id' => $this->primaryKey(),
            'name' => $this->string(150)->notNull(),
            'is_active' => $this->boolean()->notNull()->defaultValue(true),
            'sort_order' => $this->integer()->notNull()->defaultValue(100),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ], $tableOptions);
        $this->createIndex('uk_alumni_department_name', 'alumni_department', 'name', true);

        $this->createTable('alumni_course', [
            'id' => $this->primaryKey(),
            'name' => $this->string(150)->notNull(),
            'is_active' => $this->boolean()->notNull()->defaultValue(true),
            'sort_order' => $this->integer()->notNull()->defaultValue(100),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ], $tableOptions);
        $this->createIndex('uk_alumni_course_name', 'alumni_course', 'name', true);

        $this->createTable('alumni_graduation_year', [
            'id' => $this->primaryKey(),
            'year' => $this->integer()->notNull(),
            'is_active' => $this->boolean()->notNull()->defaultValue(true),
            'sort_order' => $this->integer()->notNull()->defaultValue(100),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ], $tableOptions);
        $this->createIndex('uk_alumni_graduation_year_year', 'alumni_graduation_year', 'year', true);

        $this->createTable('alumni_member', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'member_type' => $this->string(20)->notNull()->defaultValue('student'),
            'verification_status' => $this->string(20)->notNull()->defaultValue('unverified'),
            'department_id' => $this->integer()->null(),
            'course_id' => $this->integer()->null(),
            'graduation_year_id' => $this->integer()->null(),
            'verified_at' => $this->dateTime()->null(),
            'verified_by' => $this->integer()->null(),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ], $tableOptions);
        $this->createIndex('uk_alumni_member_user', 'alumni_member', 'user_id', true);
        $this->createIndex('idx_alumni_member_type', 'alumni_member', 'member_type');
        $this->createIndex('idx_alumni_member_verification', 'alumni_member', 'verification_status');
        $this->addForeignKey('fk_alumni_member_user', 'alumni_member', 'user_id', 'user', 'id', 'CASCADE', 'CASCADE');
        $this->addForeignKey('fk_alumni_member_department', 'alumni_member', 'department_id', 'alumni_department', 'id', 'SET NULL', 'SET NULL');
        $this->addForeignKey('fk_alumni_member_course', 'alumni_member', 'course_id', 'alumni_course', 'id', 'SET NULL', 'SET NULL');
        $this->addForeignKey('fk_alumni_member_year', 'alumni_member', 'graduation_year_id', 'alumni_graduation_year', 'id', 'SET NULL', 'SET NULL');
        $this->addForeignKey('fk_alumni_member_verified_by', 'alumni_member', 'verified_by', 'user', 'id', 'SET NULL', 'SET NULL');

        $this->createTable('alumni_club', [
            'id' => $this->primaryKey(),
            'name' => $this->string(100)->notNull(),
            'focus' => $this->string(120)->null(),
            'description' => $this->text()->null(),
            'space_id' => $this->integer()->null(),
            'leader_user_id' => $this->integer()->null(),
            'status' => $this->string(20)->notNull()->defaultValue('active'),
            'sort_order' => $this->integer()->notNull()->defaultValue(100),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ], $tableOptions);
        $this->createIndex('uk_alumni_club_name', 'alumni_club', 'name', true);
        $this->createIndex('uk_alumni_club_space', 'alumni_club', 'space_id', true);
        $this->createIndex('idx_alumni_club_leader', 'alumni_club', 'leader_user_id');
        $this->createIndex('idx_alumni_club_status', 'alumni_club', 'status');
        $this->addForeignKey('fk_alumni_club_space', 'alumni_club', 'space_id', 'space', 'id', 'SET NULL', 'SET NULL');
        $this->addForeignKey('fk_alumni_club_leader', 'alumni_club', 'leader_user_id', 'user', 'id', 'SET NULL', 'SET NULL');

        $this->createTable('alumni_club_position', [
            'id' => $this->primaryKey(),
            'club_id' => $this->integer()->notNull(),
            'user_id' => $this->integer()->notNull(),
            'position' => $this->string(30)->notNull(),
            'appointed_by' => $this->integer()->null(),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ], $tableOptions);
        $this->createIndex('uk_alumni_position_club_user', 'alumni_club_position', ['club_id', 'user_id'], true);
        $this->createIndex('idx_alumni_position_club_role', 'alumni_club_position', ['club_id', 'position']);
        $this->createIndex('idx_alumni_position_user', 'alumni_club_position', 'user_id');
        $this->addForeignKey('fk_alumni_position_club', 'alumni_club_position', 'club_id', 'alumni_club', 'id', 'CASCADE', 'CASCADE');
        $this->addForeignKey('fk_alumni_position_user', 'alumni_club_position', 'user_id', 'user', 'id', 'CASCADE', 'CASCADE');
        $this->addForeignKey('fk_alumni_position_appointed_by', 'alumni_club_position', 'appointed_by', 'user', 'id', 'SET NULL', 'SET NULL');

        $this->createTable('alumni_audit_log', [
            'id' => $this->primaryKey(),
            'actor_user_id' => $this->integer()->null(),
            'action' => $this->string(100)->notNull(),
            'target_type' => $this->string(100)->null(),
            'target_id' => $this->integer()->null(),
            'summary' => $this->string(500)->notNull(),
            'metadata' => $this->text()->null(),
            'ip_address' => $this->string(45)->null(),
            'created_at' => $this->dateTime()->notNull(),
        ], $tableOptions);
        $this->createIndex('idx_alumni_audit_action', 'alumni_audit_log', 'action');
        $this->createIndex('idx_alumni_audit_actor', 'alumni_audit_log', 'actor_user_id');
        $this->createIndex('idx_alumni_audit_created', 'alumni_audit_log', 'created_at');
    }

    public function safeDown()
    {
        $this->dropTable('alumni_audit_log');
        $this->dropTable('alumni_club_position');
        $this->dropTable('alumni_club');
        $this->dropTable('alumni_member');
        $this->dropTable('alumni_graduation_year');
        $this->dropTable('alumni_course');
        $this->dropTable('alumni_department');
    }
}
