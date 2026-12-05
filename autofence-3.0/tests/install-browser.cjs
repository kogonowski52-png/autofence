/* Requires an empty disposable database and a prepared setup-key.php. */
const assert=require('node:assert/strict');
const fs=require('node:fs/promises');
const {chromium}=require(process.env.AF_PLAYWRIGHT||'playwright-core');

async function run() {
    const file=process.env.AF_INSTALL_JSON;
    assert.ok(file,'Set AF_INSTALL_JSON to isolated installer credentials.');
    const {email,password,key,domain,...database}=JSON.parse(await fs.readFile(file,'utf8'));
    const browser=await chromium.launch({executablePath:process.env.AF_CHROMIUM||'/usr/bin/chromium',args:['--no-sandbox']});
    try {
        const page=await browser.newPage();
        for (const [action,pattern] of [['test',/Połączenie z bazą działa/],['install',/Zakończono instalację/]]) {
            assert.equal((await page.goto(domain+'/instalator')).status(),200);
            const csrf=await page.locator('[name=csrf]').inputValue();
            const response=await page.request.post(domain+'/instalator',{form:{...database,csrf,key,domain,action,admin_email:email,admin_password:password}});
            assert.equal(response.status(),200);
            assert.match(await response.text(),pattern);
        }
        assert.equal((await page.request.get(domain+'/instalator')).status(),410);
        assert.equal((await page.request.get(domain+'/config/local.php')).status(),404);
        await page.goto(domain+'/administracja');
        await page.locator('[name=email]').fill(email);
        await page.locator('[name=password]').fill(password);
        await page.getByRole('button',{name:'Zaloguj',exact:true}).click();
        await page.getByRole('heading',{name:'Centrum sprzedaży',exact:true}).waitFor();
        const users=await page.goto(domain+'/administracja?modul=uzytkownicy');
        assert.equal(users.status(),200);
        assert.match(await page.locator('main').innerText(),/Właściciel/);
        console.log('OK test połączenia, czysta instalacja HTTP, zamknięcie instalatora, login i dostęp właściciela');
    } finally { await browser.close(); }
}
run().catch(error=>{console.error(error);process.exitCode=1;});
