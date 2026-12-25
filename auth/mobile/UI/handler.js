document.getElementById('id_submitbutton').hidden = true;
document.getElementById('fitem_id_password').hidden = true;
document.getElementById('fitem_id_tempcode').hidden = true;

let loaded = false;

function sendPassword() {
    document.getElementById('id_code').hidden = true;
    if (loaded === false) {
        event.preventDefault();
        let spliter = '';
        if (document.location.href.includes('/login')) {
            spliter = '/login';
        } else {
            spliter = '/auth';
        }
        let domain = document.location.href.split(spliter)[0];
        let url = domain + '/auth/mobile/send_code.php';
        document.getElementById('id_username').hidden = true;
        let whereas = window.location.href;
        let func = 'pre_registration';
        if (whereas.includes('forgot_password')) {
            func = 'forgot_password';
        }

        let posting = $.getJSON(url, {
            username: document.getElementById('id_username').value,
            function: func
        });

        posting.done(function (data) {
            if (data.code === '0') {
                document.getElementById('fitem_id_password').hidden = false;
                document.getElementById('fitem_id_tempcode').hidden = false;
                document.getElementById('id_submitbutton').hidden = false;
                document.getElementById('fitem_id_username').hidden = true;
                loaded = true;
            } else if (data.code === '11') {
                document.getElementById('id_username').hidden = false;
                document.getElementById('id_code').hidden = false;
                alert('شما نمی توانید از این نام کاربری استفاده کنید.');
            } else {
                document.getElementById('id_username').hidden = false;
                document.getElementById('id_code').hidden = false;
                alert('مشکل در ارسال پیامک.');
            }
        });
    } else {
        document.getElementById('id_username').submit();
    }
}
