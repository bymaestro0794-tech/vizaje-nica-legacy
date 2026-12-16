// Export downloaded OSM relation/full XML files. Usage: node tools/export-sector-boundaries.cjs <directory>
const fs = require('fs');
const path = require('path');
const sectors = [
    [58512, 'Centru'], [1813306, 'Botanica'], [1813315, 'Ciocana'],
    [1813316, 'Rîșcani'], [1813297, 'Buiucani']
];
function attributes(text) {
    return Object.fromEntries([...text.matchAll(/([\w:]+)="([^"]*)"/g)].map(m => [m[1], m[2]]));
}
const features = sectors.map(([id, name]) => {
    const xml = fs.readFileSync(path.join(process.argv[2], `osm-${id}.xml`), 'utf8');
    const nodes = new Map(), ways = new Map();
    for (const m of xml.matchAll(/<node\b([^>]+)\/?\s*>/g)) {
        const a = attributes(m[1]);
        nodes.set(a.id, [Number(a.lon), Number(a.lat)]);
    }
    for (const m of xml.matchAll(/<way\b([^>]+)>([\s\S]*?)<\/way>/g)) {
        ways.set(attributes(m[1]).id, [...m[2].matchAll(/<nd\b([^>]+)>/g)].map(n => attributes(n[1]).ref));
    }
    const relation = [...xml.matchAll(/<relation\b([^>]+)>([\s\S]*?)<\/relation>/g)]
        .find(m => attributes(m[1]).id === String(id));
    if (!relation) throw Error('Missing relation ' + id);
    const members = [...relation[2].matchAll(/<member\b([^>]+)>/g)].map(m => attributes(m[1]));
    if (members.some(m => m.type === 'relation' && ['outer','inner'].includes(m.role))) throw Error('Nested boundary');
    function rings(role) {
        const pending = members.filter(m => m.type === 'way' && (m.role || 'outer') === role)
            .map(m => ways.get(m.ref)?.slice());
        if (pending.some(w => !w || w.length < 2)) throw Error('Missing way');
        const result = [];
        while (pending.length) {
            let ring = pending.pop();
            while (ring[0] !== ring[ring.length - 1]) {
                const i = pending.findIndex(w => w[0] === ring.at(-1) || w.at(-1) === ring.at(-1));
                if (i < 0) throw Error('Open ring ' + id);
                let next = pending.splice(i, 1)[0];
                if (next[0] !== ring.at(-1)) next.reverse();
                ring.push(...next.slice(1));
            }
            const coords = ring.map(n => nodes.get(n));
            if (coords.length < 4 || coords.some(p => !p || p.some(v => !Number.isFinite(v)))) throw Error('Invalid ring');
            result.push(coords);
        }
        return result;
    }
    const outer = rings('outer'), inner = rings('inner');
    if (!outer.length || (inner.length && outer.length !== 1)) throw Error('Ambiguous holes');
    return {type:'Feature', properties:{sector:name, osm_relation:id},
        geometry:{type:'MultiPolygon', coordinates:outer.map(r => [r, ...inner])}};
});
fs.mkdirSync('application/data', {recursive:true});
fs.writeFileSync('application/data/chisinau-sectors.geojson', JSON.stringify({
    type:'FeatureCollection', version:'osm-2026-12-16',
    attribution:'© OpenStreetMap contributors, ODbL 1.0; https://www.openstreetmap.org/copyright',
    features
}) + '\n');
