// Persist each request ID before contacting WhatsApp. No automatic repeat
// after an ambiguous send: the database and this ledger are not atomic with WA.
'use strict';
const fs = require('node:fs');
const path = require('node:path');
const { randomUUID } = require('node:crypto');

const validKey = key => typeof key === 'string' && /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(key);
class Ledger {
    constructor(dir) {
        this.dir = dir;
        fs.mkdirSync(dir, {recursive:true, mode:0o700});
    }
    file(key) {
        if (!validKey(key)) throw new Error('Invalid request key');
        return path.join(this.dir, key + '.json');
    }
    get(key) {
        try { return JSON.parse(fs.readFileSync(this.file(key), 'utf8')); }
        catch(e) { if (e.code === 'ENOENT') return null; throw e; }
    }
    write(key, record) {
        const file = this.file(key);
        const temp = file + '.' + randomUUID() + '.tmp';
        const fd = fs.openSync(temp, 'wx', 0o600);
        try {
            fs.writeFileSync(fd, JSON.stringify(record));
            fs.fsyncSync(fd);
        } finally { fs.closeSync(fd); }
        fs.renameSync(temp, file);
    }
    begin(key) {
        const previous = this.get(key);
        if (previous) return {new:false, record:previous};
        const record = {state:'uncertain', reason:'Send started; check WhatsApp before retrying.', time:new Date().toISOString()};
        this.write(key, record);
        return {new:true, record};
    }
    sent(key, messageId) {
        const record = {state:'sent',messageId,time:new Date().toISOString()};
        this.write(key,record);
        return record;
    }
}
module.exports = {Ledger,validKey};
