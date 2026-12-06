{{--
    Thermal paper size for every print page (receipt, sales report, shift report).
    Include it in <head> after the page's own <style>, and give the printed
    block the class "print-paper".

    Sizes:  80mm roll -> 72mm printable,  58mm roll -> 48mm printable.
    The cashier picks the size with the 58mm / 80mm switch at the top of the page;
    the choice is remembered on that computer. ?paper=58 or ?paper=80 in the URL
    also works (and is remembered).
--}}
<style>
    :root { --paper-w: 80mm; --content-w: 72mm; }
    html[data-paper="58"] { --paper-w: 58mm; --content-w: 48mm; }

    .print-paper { width: var(--content-w) !important; }
    html[data-paper="58"] .print-paper { font-size: 11px !important; }

    .paper-switch {
        position: fixed; top: 20px; left: 50%; transform: translateX(-50%); z-index: 1000;
        display: flex; border: 1px solid #000; border-radius: 6px; overflow: hidden; background: #fff;
        font-family: Arial, Helvetica, sans-serif;
    }
    .paper-switch button {
        border: none; background: #fff; color: #000; padding: 9px 14px; font-size: 14px; cursor: pointer;
    }
    .paper-switch button + button { border-left: 1px solid #000; }
    .paper-switch button.active { background: #000; color: #fff; }

    @page { size: 80mm 297mm; margin: 0; }

    @media print {
        html, body { width: var(--paper-w) !important; margin: 0 !important; padding: 0 !important; background: #fff !important; }
        .paper-switch { display: none !important; }
        .print-paper { margin: 0 auto !important; padding-top: 3mm !important; box-shadow: none !important; }
    }
</style>
<script>
    (function () {
        var KEY = 'pos_paper_size';
        var SIZES = ['58', '80'];

        function saved() {
            try { return localStorage.getItem(KEY); } catch (e) { return null; }
        }
        function save(size) {
            try { localStorage.setItem(KEY, size); } catch (e) {}
        }

        var fromUrl = new URLSearchParams(location.search).get('paper');
        var size = SIZES.indexOf(fromUrl) >= 0 ? fromUrl : (SIZES.indexOf(saved()) >= 0 ? saved() : '80');
        if (fromUrl === size) save(size);
        document.documentElement.setAttribute('data-paper', size);

        var pageStyle = document.createElement('style');

        // page = paper width x the printed block's real length, so no A4 page and no blank feed
        function fitPage() {
            var paper = document.querySelector('.print-paper');
            if (!paper) return;
            if (!pageStyle.parentNode) document.head.appendChild(pageStyle);
            var heightMm = Math.ceil(paper.getBoundingClientRect().height * 25.4 / 96) + 10;
            pageStyle.textContent = '@page { size: ' + size + 'mm ' + heightMm + 'mm; margin: 0; }';
        }

        function setSize(newSize) {
            size = newSize;
            save(size);
            document.documentElement.setAttribute('data-paper', size);
            document.querySelectorAll('.paper-switch button').forEach(function (b) {
                b.classList.toggle('active', b.getAttribute('data-size') === size);
            });
            fitPage();
        }

        document.addEventListener('DOMContentLoaded', function () {
            var bar = document.createElement('div');
            bar.className = 'paper-switch';
            SIZES.forEach(function (s) {
                var b = document.createElement('button');
                b.type = 'button';
                b.textContent = s + 'mm';
                b.setAttribute('data-size', s);
                b.onclick = function () { setSize(s); };
                bar.appendChild(b);
            });
            document.body.appendChild(bar);
            setSize(size);
        });

        window.addEventListener('load', fitPage);
        window.addEventListener('beforeprint', fitPage);
        window.fitPrintPaper = fitPage;
    })();
</script>
