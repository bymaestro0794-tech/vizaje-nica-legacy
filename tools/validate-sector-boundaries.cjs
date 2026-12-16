const fs = require('fs');
const data = JSON.parse(fs.readFileSync('application/data/chisinau-sectors.geojson', 'utf8'));
function cross(a,b,c) {
    return (b[0]-a[0])*(c[1]-a[1]) - (b[1]-a[1])*(c[0]-a[0]);
}
function intersects(a,b,c,d) {
    return cross(a,b,c)*cross(a,b,d)<0 && cross(c,d,a)*cross(c,d,b)<0;
}
let errors = 0;
for (const feature of data.features) {
    let edges = 0, crossings = 0;
    for (const polygon of feature.geometry.coordinates) for (const ring of polygon) {
        const n = ring.length-1;
        if (n<3 || String(ring[0])!==String(ring[n]) || ring.some(([x,y]) => !Number.isFinite(x) || !Number.isFinite(y)
            || x<28 || x>29 || y<46 || y>48)) throw Error('Invalid ring');
        edges += n;
        for (let i=0; i<n; i++) for (let j=i+2; j<n; j++) {
            if (i===0 && j===n-1) continue;
            if (intersects(ring[i],ring[i+1],ring[j],ring[j+1])) crossings++;
        }
    }
    console.log(feature.properties.sector, 'edges:',edges,'self-crossings:',crossings);
    errors += crossings;
}
if (errors) process.exitCode = 1;
