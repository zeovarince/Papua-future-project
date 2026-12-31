<?php
declare(strict_types=1);
namespace App\Validators;
final class FaqValidator
{
    public static function validate(array $input): array
    {
        $str=static fn(string $key):string=>isset($input[$key])&&is_scalar($input[$key])?trim((string)$input[$key]):'';
        $optional=static fn(string $key):?string=>($value=$str($key))!==''?$value:null;
        $q=$str('question');$a=$str('answer');$sort=filter_var($input['sort_order']??0,FILTER_VALIDATE_INT);
        $data=['question'=>$q,'answer'=>$a,'sort_order'=>$sort===false?0:max(-10000,min(10000,$sort)),'is_published'=>!empty($input['is_published'])?1:0,'question_en'=>$optional('question_en'),'answer_en'=>$optional('answer_en')];$errors=[];
        if($q===''||mb_strlen($q)>300)$errors['question']='Pertanyaan wajib diisi, maksimal 300 karakter.';
        if($a===''||mb_strlen($a)>65535)$errors['answer']='Jawaban wajib diisi.';
        if($data['question_en']!==null&&mb_strlen($data['question_en'])>300)$errors['question_en']='Pertanyaan bahasa Inggris maksimal 300 karakter.';
        if($data['answer_en']!==null&&mb_strlen($data['answer_en'])>65535)$errors['answer_en']='Jawaban bahasa Inggris terlalu panjang.';
        return [$data,$errors];
    }
}
