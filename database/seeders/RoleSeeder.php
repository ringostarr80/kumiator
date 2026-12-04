<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Rollen, Rechte und ihre Bindung stehen im Code (ADR-0007). Dieser Seeder läuft bei jedem Deploy
 * (`composer setup`, `composer deploy`) und stellt diesen Stand her: Er legt fehlende Rollen und Rechte
 * an und gleicht die Rechte jeder Rolle an die Bindung im Enum `RoleName` an, auch durch Entziehen.
 * Rollen, die nur in der Datenbank stehen, ignoriert er.
 *
 * Pro Person vergebene Rechte fasst er nicht an. So bleibt etwa `activity-log.view` bei den Personen,
 * denen `activity-log:grant` es gegeben hat: Das Recht gibt Einblick in personenbezogene Daten anderer
 * und gehört deshalb an keine Rolle (Need-to-know, Art. 32 DSGVO).
 */
class RoleSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (PermissionName::cases() as $permission) {
            Permission::findOrCreate($permission->value);
        }

        // Läuft der Seeder unter `WithoutModelEvents`, leert Spatie seinen Cache beim Anlegen nicht, und die
        // Bindung fände neu angelegte Rechte nicht.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (RoleName::cases() as $roleName) {
            /** @var Role $role */
            $role = Role::findOrCreate($roleName->value);
            $this->reconcilePermissions($role, $roleName->permissions());
        }
    }

    /**
     * Spatie feuert die Events zum Vergeben und Entziehen auch ohne Änderung, und `syncPermissions()`
     * entzieht erst alles. Beides schriebe bei jedem Deploy Einträge ins Audit-Log, die keine Änderung
     * beschreiben. Deshalb nur die Differenz.
     *
     * @param list<PermissionName> $permissions
     */
    private function reconcilePermissions(Role $role, array $permissions): void
    {
        $wanted = array_map(static fn (PermissionName $permission): string => $permission->value, $permissions);
        /** @var list<string> $current */
        $current = $role->permissions()->pluck('name')->all();

        $missing = array_diff($wanted, $current);
        $surplus = array_diff($current, $wanted);

        if ($missing !== []) {
            $role->givePermissionTo($missing);
        }

        if ($surplus !== []) {
            $role->revokePermissionTo($surplus);
        }
    }
}
