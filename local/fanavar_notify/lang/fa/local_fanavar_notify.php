<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'اعلان خودکار فن‌آور';

$string['rules_heading'] = 'قوانین اعلان';
$string['addrule'] = 'افزودن قانون جدید';
$string['editrule'] = 'ویرایش قانون';
$string['actions'] = 'عملیات';
$string['viewlogs'] = 'مشاهده گزارش ارسال‌ها';
$string['lastmodified'] = 'آخرین تغییر';

// فیلدها (کلیدهای یکتا برای جلوگیری از تداخل/کش)
$string['field_enabled'] = 'فعال';
$string['field_name'] = 'نام';

$string['trigger'] = 'تریگر (رویداد)';
$string['channel'] = 'کانال ارسال';
$string['template'] = 'قالب پیام';
$string['conditions'] = 'شرایط (JSON ساده)';
$string['conditions_help'] = 'فعلاً فقط courseids پشتیبانی می‌شود. مثال: {"courseids":[2,5,9]}';
$string['throttle'] = 'فاصلهٔ حداقلی تکرار (بر حسب ثانیه برای هر کاربر/قانون)';
$string['throttle_help'] = 'مثلاً 43200 یعنی هر 12 ساعت فقط یکبار برای هر کاربر و هر قانون.';

// گزینه‌های تریگر
$string['trig_user_enrolled'] = 'ثبت‌نام کاربر در درس (user_enrolled)';

// راهنما/پیش‌نمایش
$string['hint_template_vars'] = 'متغیرهای قابل استفاده: {fullname}, {firstname}, {lastname}, {username}, {coursename}, {teacher}, {shortname}, {quizname}, {openat}, {wwwroot}, {date}, {time}, {assignname}, {dueat}';$string['preview_hint'] = 'پیش‌نمایش: هنگام تایپ در قالب، پیام نمونه زیر نمایش داده می‌شود.';

// تنظیمات پلاگین
$string['batchsize'] = 'تعداد پیام در هر اجرای کرون';
$string['batchsize_desc'] = 'حداکثر تعداد پیام‌هایی که در هر اجرای cron پردازش می‌شوند.';
$string['enableemailfallback'] = 'ارسال ایمیل در صورت خطای پیامک';
$string['enableemailfallback_desc'] = 'در صورت شکست ارسال SMS، ایمیل جایگزین ارسال شود.';
$string['smssender'] = 'سرویس پیامک';
$string['smssender_desc'] = 'انتخاب روش ارسال پیامک (Auth Mobile/برکا یا API سفارشی).';

// عمومی
$string['yes'] = 'بله';
$string['no'] = 'خیر';
$string['enable'] = 'فعال‌سازی';
$string['disable'] = 'غیرفعال‌سازی';
$string['delete'] = 'حذف';
$string['edit'] = 'ویرایش';
$string['savechanges'] = 'ذخیرهٔ تغییرات';
$string['cancel'] = 'انصراف';
$string['viewlogs'] = 'گزارش ارسال‌ها';
$string['recommended'] = 'متغیرهای پیشنهادی:';

