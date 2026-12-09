<?php

use yii\db\Migration;

class m261209_000001_alter_producteur_telephone extends Migration
{
    public function up(): void
    {
        $this->alterColumn('producteur', 'telephone', $this->string(255)->null());
    }

    public function down(): void
    {
        $this->alterColumn('producteur', 'telephone', $this->string(20)->null());
    }
}
