<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminStudentClass extends Model
{
    protected $table = 'student_classes';
    protected $primaryKey = 'age';
    public $incrementing = false;
    public $timestamps = false;
    protected $fillable = ['age', 'archived_at'];
    protected $casts = ['age' => 'integer', 'archived_at' => 'datetime'];

    public function code(): string
    {
        return 'U-'.$this->age;
    }

    public function label(): string
    {
        return 'U'.$this->age;
    }

    public static function activeOptions(bool $lock = false): array
    {
        $query = self::whereNull('archived_at')->orderBy('age');
        if ($lock) $query->lockForUpdate();

        return $query->get()->mapWithKeys(fn (self $class) => [$class->code() => $class->label()])->all();
    }

    public static function activeCode(mixed $group, array $options): ?string
    {
        if (!is_string($group)) return null;

        return isset($options[$group]) ? $group : (array_search($group, $options, true) ?: null);
    }
}
