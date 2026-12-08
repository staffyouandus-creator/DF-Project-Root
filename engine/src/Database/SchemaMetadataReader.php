<?php
declare(strict_types=1);

namespace DealFinder\Engine\Database;

/** Read-only metadata port. Implementations must not inspect or mutate table rows. */
interface SchemaMetadataReader
{
    public function engine(string $table): ?string;
    /** @return array<string, array{type:string, nullable:bool}> */
    public function columns(string $table): array;
    /** @return array<string, list<array{non_unique:int, sequence:int, column:string, sub_part:?int}>> */
    public function indexes(string $table): array;
}
