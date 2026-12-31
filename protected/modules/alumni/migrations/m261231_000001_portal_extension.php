<?php

use humhub\components\Migration;

/**
 * Extends the alumni module with directory attributes, work/education history,
 * private alumni messaging and community listings.
 */
class m261231_000001_portal_extension extends Migration
{
    public function safeUp()
    {
        $tableOptions = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->addColumn('alumni_member', 'joining_year', $this->integer()->null());
        $this->addColumn('alumni_member', 'current_city', $this->string(120)->null());
        $this->addColumn('alumni_member', 'country', $this->string(120)->null());
        $this->addColumn('alumni_member', 'hometown', $this->string(120)->null());
        $this->addColumn('alumni_member', 'chapter', $this->string(150)->null());
        $this->addColumn('alumni_member', 'company', $this->string(190)->null());
        $this->addColumn('alumni_member', 'designation', $this->string(190)->null());
        $this->addColumn('alumni_member', 'work_industry', $this->string(150)->null());
        $this->addColumn('alumni_member', 'skills', $this->text()->null());
        $this->addColumn('alumni_member', 'other_institute', $this->string(190)->null());
        $this->addColumn('alumni_member', 'other_degree', $this->string(190)->null());
        $this->createIndex('idx_alumni_member_joining_year', 'alumni_member', 'joining_year');
        $this->createIndex('idx_alumni_member_current_city', 'alumni_member', 'current_city');
        $this->createIndex('idx_alumni_member_chapter', 'alumni_member', 'chapter');

        $this->createTable('alumni_work_experience', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'company' => $this->string(190)->notNull(),
            'designation' => $this->string(190)->notNull(),
            'industry' => $this->string(150)->null(),
            'location' => $this->string(150)->null(),
            'start_year' => $this->integer()->null(),
            'end_year' => $this->integer()->null(),
            'is_current' => $this->boolean()->notNull()->defaultValue(false),
            'description' => $this->text()->null(),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ], $tableOptions);
        $this->createIndex('idx_alumni_work_user', 'alumni_work_experience', 'user_id');
        $this->addForeignKey('fk_alumni_work_user', 'alumni_work_experience', 'user_id', 'user', 'id', 'CASCADE', 'CASCADE');

        $this->createTable('alumni_education', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'institute' => $this->string(190)->notNull(),
            'degree' => $this->string(190)->notNull(),
            'field_of_study' => $this->string(190)->null(),
            'start_year' => $this->integer()->null(),
            'end_year' => $this->integer()->null(),
            'description' => $this->text()->null(),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ], $tableOptions);
        $this->createIndex('idx_alumni_education_user', 'alumni_education', 'user_id');
        $this->addForeignKey('fk_alumni_education_user', 'alumni_education', 'user_id', 'user', 'id', 'CASCADE', 'CASCADE');

        $this->createTable('alumni_message', [
            'id' => $this->primaryKey(),
            'sender_id' => $this->integer()->notNull(),
            'recipient_id' => $this->integer()->notNull(),
            'body' => $this->text()->notNull(),
            'read_at' => $this->dateTime()->null(),
            'created_at' => $this->dateTime()->notNull(),
        ], $tableOptions);
        $this->createIndex('idx_alumni_message_pair', 'alumni_message', ['sender_id', 'recipient_id', 'created_at']);
        $this->createIndex('idx_alumni_message_recipient', 'alumni_message', ['recipient_id', 'read_at']);
        $this->addForeignKey('fk_alumni_message_sender', 'alumni_message', 'sender_id', 'user', 'id', 'CASCADE', 'CASCADE');
        $this->addForeignKey('fk_alumni_message_recipient', 'alumni_message', 'recipient_id', 'user', 'id', 'CASCADE', 'CASCADE');

        $this->createTable('alumni_listing', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'type' => $this->string(30)->notNull(),
            'title' => $this->string(190)->notNull(),
            'organization' => $this->string(190)->null(),
            'location' => $this->string(150)->null(),
            'description' => $this->text()->notNull(),
            'contact_email' => $this->string(190)->null(),
            'website' => $this->string(255)->null(),
            'event_date' => $this->date()->null(),
            'status' => $this->string(20)->notNull()->defaultValue('active'),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ], $tableOptions);
        $this->createIndex('idx_alumni_listing_type', 'alumni_listing', ['type', 'status', 'created_at']);
        $this->createIndex('idx_alumni_listing_user', 'alumni_listing', 'user_id');
        $this->addForeignKey('fk_alumni_listing_user', 'alumni_listing', 'user_id', 'user', 'id', 'CASCADE', 'CASCADE');
    }

    public function safeDown()
    {
        $this->dropTable('alumni_listing');
        $this->dropTable('alumni_message');
        $this->dropTable('alumni_education');
        $this->dropTable('alumni_work_experience');
        $this->dropColumn('alumni_member', 'other_degree');
        $this->dropColumn('alumni_member', 'other_institute');
        $this->dropColumn('alumni_member', 'skills');
        $this->dropColumn('alumni_member', 'work_industry');
        $this->dropColumn('alumni_member', 'designation');
        $this->dropColumn('alumni_member', 'company');
        $this->dropColumn('alumni_member', 'chapter');
        $this->dropColumn('alumni_member', 'hometown');
        $this->dropColumn('alumni_member', 'country');
        $this->dropColumn('alumni_member', 'current_city');
        $this->dropColumn('alumni_member', 'joining_year');
    }
}
