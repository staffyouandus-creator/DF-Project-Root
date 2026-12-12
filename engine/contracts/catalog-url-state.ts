import {CATALOG_PAGE_SIZE,DEFAULT_CATALOG_VIEW,isCatalogSort,type CatalogViewOptions} from './catalog-view';

const QUERY_LIMIT=120;
const BRAND_LIMIT=160;
function bounded(value:string|null,limit:number):string{
 return typeof value==='string'?value.slice(0,limit):'';
}

/** Parse only public catalog controls; never trust a URL for a larger page size. */
export function parseCatalogViewOptions(search:string):CatalogViewOptions{
 const params=new URLSearchParams(search.startsWith('?')?search.slice(1):search);
 const query=bounded(params.get('q'),QUERY_LIMIT);
 const brand=bounded(params.get('brand'),BRAND_LIMIT);
 const rawSort=params.get('sort');
 const sort=isCatalogSort(rawSort)?rawSort:DEFAULT_CATALOG_VIEW.sort;
 return {
  query,
  brand,
  sort,
  discountOnly:params.get('discount')==='1',
  visible:CATALOG_PAGE_SIZE,
 };
}

/** Serialize filter state while preserving route, market and unrelated query parameters. */
export function writeCatalogViewOptions(search:string,options:CatalogViewOptions):string{
 const params=new URLSearchParams(search.startsWith('?')?search.slice(1):search);
 const query=bounded(options.query,QUERY_LIMIT);
 const brand=bounded(options.brand,BRAND_LIMIT).trim();
 if(query.trim())params.set('q',query);else params.delete('q');
 if(brand)params.set('brand',brand);else params.delete('brand');
 if(isCatalogSort(options.sort)&&options.sort!==DEFAULT_CATALOG_VIEW.sort)params.set('sort',options.sort);else params.delete('sort');
 if(options.discountOnly)params.set('discount','1');else params.delete('discount');
 // Visible count is intentionally transient and cannot be expanded by a crafted URL.
 params.delete('visible');
 return params.toString();
}
