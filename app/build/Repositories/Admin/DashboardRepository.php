<?php
/*   __________________________________________________
    |  Obfuscated by YAK Pro - Php Obfuscator  2.0.17  |
    |              on 2025-11-21 05:31:11              |
    |    GitHub: https://github.com/pk-fr/yakpro-po    |
    |__________________________________________________|
*/

namespace App\Repositories\Admin;

use App\Models\Faculty;
use App\Models\Group;
use App\Models\User;
use App\Models\Student;
use App\Models\Question;
use App\Models\Subject;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardRepository
{
    public function getFacultiesCount(): int
    {
        return Faculty::count();
    }
    public function getGroupsCount(): int
    {
        return Group::count();
    }
    public function getStudentsCount(): int
    {
        return Student::count();
    }
    public function getSubjectsCount(): int
    {
        return Subject::count();
    }
    public function getFacultiesWithGroupsCount()
    {
        $currentLocale = app()->getLocale();
        return Faculty::with(["\x74\162\x61\x6e\x73\154\x61\x74\151\157\156\x73" => function ($query) use ($currentLocale) {
            $query->whereHas("\x6c\141\x6e\x67\165\141\x67\145", function ($q) use ($currentLocale) {
                $q->where("\x63\157\144\145", $currentLocale);
            });
        }])->withCount("\x67\162\x6f\x75\x70\x73")->orderBy("\x67\x72\157\165\160\x73\x5f\143\157\x75\x6e\164", "\144\145\x73\x63")->get()->map(function ($faculty) {
            return ["\156\141\x6d\145" => optional($faculty->translations->first())->name, "\x67\x72\157\x75\160\x73\x5f\x63\x6f\x75\156\x74" => $faculty->groups_count];
        });
    }
    public function getFacultiesWithStudentsCount()
    {
        $currentLocale = app()->getLocale();
        return Faculty::with(["\x74\162\141\x6e\163\x6c\141\164\151\x6f\156\x73" => function ($query) use ($currentLocale) {
            $query->whereHas("\154\x61\x6e\147\165\141\x67\145", function ($q) use ($currentLocale) {
                $q->where("\143\157\144\145", $currentLocale);
            });
        }])->withCount("\163\164\x75\x64\x65\x6e\x74\x73")->orderBy("\163\164\165\144\x65\156\x74\x73\x5f\143\x6f\x75\156\x74", "\x64\145\x73\143")->get()->map(function ($faculty) {
            return ["\156\141\155\145" => optional($faculty->translations->first())->name, "\x73\x74\x75\144\x65\x6e\x74\163\x5f\x63\x6f\x75\156\164" => $faculty->students_count];
        });
    }
    public function getGroupsWithStudentsCount(int $limit = 10)
    {
        $currentLocale = app()->getLocale();
        return Group::withCount("\163\164\x75\144\x65\156\x74\x73")->orderBy("\x73\x74\165\x64\x65\x6e\x74\x73\137\143\x6f\x75\x6e\x74", "\144\145\163\143")->get()->map(function ($group) {
            return ["\x6e\141\x6d\x65" => $group->name, "\x73\x74\165\x64\x65\x6e\x74\163\137\x63\157\x75\x6e\164" => $group->students_count];
        });
    }
    public function getSubjectsWithQuestionsCount(int $limit = 10)
    {
        $currentLocale = app()->getLocale();
        return Subject::with(["\x74\162\x61\x6e\163\x6c\x61\x74\151\x6f\x6e\x73" => function ($query) use ($currentLocale) {
            $query->whereHas("\x6c\141\156\147\x75\x61\147\145", function ($q) use ($currentLocale) {
                $q->where("\143\x6f\144\x65", $currentLocale);
            });
        }])->withCount("\x71\x75\x65\163\x74\x69\x6f\x6e\163")->orderBy("\x71\165\x65\163\x74\x69\157\x6e\x73\x5f\x63\x6f\165\x6e\164", "\x64\x65\x73\143")->get()->map(function ($subject) {
            return ["\x6e\x61\x6d\x65" => optional($subject->translations->first())->name, "\161\x75\145\163\164\x69\157\x6e\163\x5f\143\157\165\x6e\164" => $subject->questions_count];
        });
    }
    public function getDashboardStatistics(): array
    {
        return ["\146\x61\x63\165\x6c\x74\151\x65\x73\137\143\x6f\165\156\x74" => $this->getFacultiesCount(), "\147\x72\x6f\x75\160\163\137\x63\x6f\x75\x6e\164" => $this->getGroupsCount(), "\163\164\x75\144\145\x6e\x74\163\x5f\143\157\x75\156\164" => $this->getStudentsCount(), "\x73\x75\x62\152\145\143\164\163\x5f\x63\x6f\165\x6e\164" => $this->getSubjectsCount()];
    }
    public function getChartData(): array
    {
        return ["\146\141\x63\x75\x6c\x74\151\145\x73\x5f\x77\151\164\x68\137\x67\162\157\165\160\163" => $this->getFacultiesWithGroupsCount(), "\x66\x61\143\165\154\164\151\145\163\x5f\167\x69\x74\x68\137\163\164\x75\144\145\156\x74\163" => $this->getFacultiesWithStudentsCount(), "\147\162\x6f\165\x70\163\137\167\x69\x74\x68\x5f\x73\164\x75\x64\145\x6e\164\x73" => $this->getGroupsWithStudentsCount(), "\163\165\142\x6a\x65\143\164\x73\137\x77\151\x74\x68\x5f\x71\165\x65\163\x74\151\x6f\x6e\163" => $this->getSubjectsWithQuestionsCount()];
    }
}
