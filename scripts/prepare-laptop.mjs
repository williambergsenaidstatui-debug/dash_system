import fs from 'node:fs';
import rhino3dm from 'rhino3dm';
import * as T from 'three';
import { mergeGeometries } from 'three/examples/jsm/utils/BufferGeometryUtils.js';
import { GLTFExporter } from 'three/examples/jsm/exporters/GLTFExporter.js';
globalThis.FileReader = class {
 readAsArrayBuffer(blob) { blob.arrayBuffer().then(value => { this.result = value; this.onloadend?.(); }); }
 readAsDataURL(blob) { blob.arrayBuffer().then(value => { this.result = `data:${blob.type};base64,${Buffer.from(value).toString('base64')}`; this.onloadend?.(); }); }
};
const rhino = await rhino3dm();
const doc = rhino.File3dm.fromByteArray(fs.readFileSync('public/models/laptop/dash-custom.3dm'));
const scene = new T.Group();
const materials = new Map();
let faces = 0;
for (let i = 0; i < doc.objects().count; i++) {
 const item = doc.objects().get(i), g = item.geometry(), attr = item.attributes();
 const original = attr.materialIndex >= 0 ? doc.materials().get(attr.materialIndex) : null;
 const name = original?.name || 'Body';
 if (!materials.has(name)) {
  const c = original?.diffuseColor || {r:78,g:80,b:88};
  const mat = new T.MeshStandardMaterial({color:new T.Color().setRGB(c.r/255,c.g/255,c.b/255,T.SRGBColorSpace),side:T.DoubleSide,metalness:/Aluminium/.test(name)?.65:0,roughness:.4});
  mat.name = name; materials.set(name,mat);
 }
 const meshes = g.constructor.name === 'Brep' ? Array.from({length:g.faces().count},(_,j)=>g.faces().get(j).getMesh(rhino.MeshType.Render)) : g.getMesh ? [g.getMesh(rhino.MeshType.Render)] : [];
 for (const mesh of meshes) {
  if (!mesh) continue;
  const geometry = new T.BufferGeometryLoader().parse(mesh.toThreejsJSON());
  const part = new T.Mesh(geometry,materials.get(name)); part.name=attr.name || name;
  scene.add(part); faces++;
 }
}
const buckets = new Map();
for (const mesh of [...scene.children]) {
 const key = mesh.material.name;
 if (!buckets.has(key)) buckets.set(key, []);
 buckets.get(key).push(mesh.geometry);
 scene.remove(mesh);
}
for (const [name, geometries] of buckets) {
 const mesh = new T.Mesh(mergeGeometries(geometries), materials.get(name));
 mesh.name = name; scene.add(mesh);
}
const data = await new GLTFExporter().parseAsync(scene,{binary:true});
fs.writeFileSync('public/models/laptop/dash-custom.glb',Buffer.from(data));
console.log(JSON.stringify({meshes:faces,bytes:data.byteLength}));
