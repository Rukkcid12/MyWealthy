import $ from 'jquery';
import Chart from 'chart.js/auto';
import grid from 'bootstrap/dist/css/bootstrap-grid.min.css?inline';
import icons from 'bootstrap-icons/font/bootstrap-icons.min.css?raw';
import iconFont from 'bootstrap-icons/font/fonts/bootstrap-icons.woff2?inline';
import jakarta from '@fontsource-variable/plus-jakarta-sans/files/plus-jakarta-sans-latin-wght-normal.woff2?inline';
import shell from '../css/shell.css?inline';

if (document.querySelector('#mwSide, #loginForm')) {
    window.Chart = Chart;
    const style = document.createElement('style');
    style.textContent = (document.querySelector('#overview') ? grid : '') +
        icons.replace(/src:[^}]+?format\(["']?woff["']?\)/, 'src:url('+iconFont+')') +
        '@font-face{font-family:Jakarta;font-weight:200 800;src:url('+jakarta+')}' + shell;
    document.head.append(style);
}
if (document.querySelector('#mwSide')) {
    const mobile = matchMedia('(max-width: 980px)');
    function setOpen(open) {
        $('body').toggleClass('navOpen',open);
        $('#mwToggle').attr('aria-expanded',String(open));
        $('#mwSide').prop('inert',mobile.matches && !open);
        $('#mwShade').prop('hidden',!open || !mobile.matches);
    }
    function reset(){setOpen(!mobile.matches && localStorage.mwNav !== 'closed')}
    reset();
    mobile.addEventListener('change',reset);
    $('#mwToggle,#mwShade').on('click',()=>{
        const open = !$('body').hasClass('navOpen');
        setOpen(open);
        if (!mobile.matches) localStorage.mwNav=open?'open':'closed';
        if (mobile.matches && open) $('.mwBrand').trigger('focus');
    });
    $('#mwSide summary').on('click',function(event){
        if (mobile.matches || $('body').hasClass('navOpen')) return;
        event.preventDefault();
        setOpen(true);
        this.parentElement.open = true;
        this.scrollIntoView({block:'nearest'});
    });
    $(document).on('keydown',e=>{
        if(e.key==='Escape' && mobile.matches){setOpen(false);$('#mwToggle').trigger('focus')}
    });
}

$('#showPassword').on('click', function(){
    const visible = $('#password').attr('type') === 'password';
    $('#password').attr('type',visible ? 'text' : 'password');
    $(this).attr('aria-pressed',String(visible)).find('i').toggleClass('bi-eye bi-eye-slash');
});
$('#loginForm').on('submit',function(){
    $(this).find(':submit').prop('disabled',true).text('Memeriksa…');
});
$(window).on('pageshow',()=>$('#loginForm :submit').prop('disabled',false).text('Masuk'));
