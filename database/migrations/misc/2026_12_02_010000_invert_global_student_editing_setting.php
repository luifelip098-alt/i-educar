<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class InvertGlobalStudentEditingSetting extends Migration
{
    private const OLD_KEY = 'legacy.app.alunos.permitir_edicao_global_niveis_superiores';

    private const NEW_KEY = 'legacy.app.alunos.restringir_edicao_nivel_escola';

    public function up()
    {
        $newSettingExists = DB::table('settings')->where('key', self::NEW_KEY)->exists();

        if (!$newSettingExists) {
            $oldSetting = DB::table('settings')->where('key', self::OLD_KEY)->first();

            if ($oldSetting) {
                DB::table('settings')
                    ->where('key', self::OLD_KEY)
                    ->update($this->attributes());

                return;
            }

            $categoryId = DB::table('settings_categories')
                ->where('name', 'Administrativo')
                ->value('id');

            DB::table('settings')->insert($this->attributes() + [
                'setting_category_id' => $categoryId,
                'created_at' => now(),
            ]);
        }

        DB::table('settings')->where('key', self::OLD_KEY)->delete();
    }

    public function down()
    {
        DB::table('settings')
            ->where('key', self::NEW_KEY)
            ->update([
                'key' => self::OLD_KEY,
                'value' => '1',
                'description' => 'Permitir que usuários poli-institucionais e institucionais editem alunos de qualquer escola',
                'hint' => 'Quando ativado, esses níveis podem editar alunos mesmo sem vínculo com a escola da matrícula.',
                'updated_at' => now(),
            ]);
    }

    private function attributes(): array
    {
        return [
            'key' => self::NEW_KEY,
            'value' => '0',
            'type' => 'boolean',
            'description' => 'Bloquear usuários do nível Escola de editar alunos de outras escolas',
            'hint' => 'Quando marcado, usuários do nível Escola só podem editar alunos matriculados nas escolas às quais estão vinculados. Poli-institucional e institucional continuam com acesso a todos os alunos.',
            'updated_at' => now(),
        ];
    }
}
