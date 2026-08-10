const laiks = document.getElementById('countdown');

if (laiks) {
    const beigas = parseInt(laiks.dataset.deadline, 10) * 1000;

    function papildinatAtlikuso() {
        const atlikums = Math.max(0, beigas - Date.now());
        const sekundes = Math.floor(atlikums / 1000) % 60;
        const minutes = Math.floor(atlikums / 60000) % 60;
        const stundas = Math.floor(atlikums / 3600000);

        laiks.textContent = papildinatNulli(stundas) + ':' + papildinatNulli(minutes) + ':' + papildinatNulli(sekundes);

        if (atlikums <= 0) {
            clearInterval(taimeris);
            location.reload();
        }
    }

    function papildinatNulli(skaitlis) {
        return skaitlis < 10 ? '0' + skaitlis : skaitlis;
    }

    papildinatAtlikuso();
    const taimeris = setInterval(papildinatAtlikuso, 1000);
}
