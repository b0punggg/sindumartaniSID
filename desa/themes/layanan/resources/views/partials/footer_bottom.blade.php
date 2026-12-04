<div class="bpjs-footer-bottom">
    <div class="bpjs-wrap">
        <span>&copy; {{ date('Y') }} {{ ucwords(setting('sebutan_desa')) }} {{ $desa['nama_desa'] }}</span>
        <span>
            <a href="https://github.com/OpenSID/OpenSID" rel="noopener noreferrer" target="_blank">OpenSID {{ AmbilVersi() }}</a>
        </span>
    </div>
</div>
<script type="text/javascript">
    function printDiv(divName) {
        var printContents = document.getElementById(divName).innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
    }
</script>
