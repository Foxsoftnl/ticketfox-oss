<?php

namespace App\Resources;

/** Alle kaartsoorten, op URL-segment. */
class Registry
{
    /** @return array<string, class-string<resource>> */
    public static function all(): array
    {
        return collect([
            OrganisationResource::class,
            LocationResource::class,
            SupplierResource::class,
            SupplierContactResource::class,
            RoomResource::class,
            PersonResource::class,
            PersonGroupResource::class,
            OperatorResource::class,
            OperatorGroupResource::class,
            PermissionGroupResource::class,
            TicketResource::class,
            PlanningRoleResource::class,
            DayScheduleResource::class,
            AppointmentResource::class,
            ProblemResource::class,
            ChangeResource::class,
            ChangeActivityResource::class,
            MailAccountResource::class,
            MailImportLogResource::class,
            TaskResource::class,
            TaskSeriesResource::class,
            ContractResource::class,
            AgreementResource::class,
            AgreementTemplateResource::class,
        ])->mapWithKeys(fn ($r) => [$r::slug() => $r])->all();
    }

    public static function resolve(string $slug): Resource
    {
        $class = self::all()[$slug] ?? abort(404);

        return new $class;
    }
}
