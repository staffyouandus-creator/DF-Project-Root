<?php
declare(strict_types=1);
require_once __DIR__.'/PortalRuntimeState.php';
require_once __DIR__.'/HeroCampaignRepository.php';

/** Request-local authority selector for custom HERO campaigns. SQL failures never fall back to stale files. */
final class DF_HeroCampaignRuntime {
    private static ?DF_HeroCampaignRepository $repository=null;
    private static ?string $authority=null;
    private static function repository(?PDO $pdo=null): DF_HeroCampaignRepository {
        return $pdo!==null?DF_HeroCampaignRepository::connect($pdo):(self::$repository??=DF_HeroCampaignRepository::connect(DF_PortalRuntimeConnection::open()));
    }
    public static function authority(?PDO $pdo=null): string {
        if($pdo!==null)return self::repository($pdo)->authority();
        return self::$authority??=self::repository()->authority();
    }
    public static function active(?PDO $pdo=null): bool { return self::authority($pdo)==='mysql'; }
    public static function label(): string {
        try{return self::active()?'MySQL autorevole':'File autorevoli';}
        catch(Throwable){return 'Autorità non verificabile';}
    }
    public static function read(): array {
        if(!self::active())throw new LogicException('Hero SQL is not authoritative');
        return self::repository()->read();
    }
    public static function mutate(int $actor,Closure $mutator,?PDO $pdo=null): mixed {
        if(!self::active($pdo))throw new LogicException('Hero SQL is not authoritative');
        return self::repository($pdo)->mutate($actor,$mutator);
    }
    public static function preview(PDO $pdo,int $actor,string $hex,Closure $readFiles): array {
        return self::repository($pdo)->preview($actor,$hex,$readFiles);
    }
    public static function transition(PDO $pdo,string $operation,int $actor,string $hex,string $token,Closure $readFiles,Closure $stageFiles): void {
        self::repository($pdo)->transition($operation,$actor,$hex,$token,$readFiles,$stageFiles);
        self::$authority=null;
    }
}
