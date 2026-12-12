import type {HomeOffer} from '../../../contracts/home-offers';

export default function CatalogOfferCard({offer}:{offer:HomeOffer}){
 const discounted=offer.verified&&offer.discount_pct>0&&offer.discount!=='';
 const rating=offer.review_rating;
 const hasRating=rating!==null&&offer.review_count>0;
 return <article className="catalog-offer-card" data-verified="true">
  <a className="catalog-offer-card__media" href={offer.url} target="_blank" rel="sponsored noopener noreferrer" aria-label={offer.title}>
   <img src={offer.image} alt={offer.image_alt} loading="lazy" decoding="async"/>
   {discounted&&<span className="catalog-offer-card__discount">{offer.discount}</span>}
   {offer.deal_badge&&<span className="catalog-offer-card__deal">{offer.deal_badge}</span>}
  </a>
  <div className="catalog-offer-card__body">
   {offer.brand!==null&&offer.brand.trim()!==''&&<p className="catalog-offer-card__brand">{offer.brand}</p>}
   <h3 className="catalog-offer-card__title"><a href={offer.url} target="_blank" rel="sponsored noopener noreferrer">{offer.title}</a></h3>
   {hasRating&&<p className="catalog-offer-card__rating" aria-label={'Valutazione '+rating.toFixed(1)+' su 5, '+offer.review_count+' recensioni'}><span aria-hidden="true">★</span> {rating.toFixed(1)} <span>({offer.review_count})</span></p>}
   <div className="catalog-offer-card__price">
    <strong>{offer.price}</strong>
    {offer.old_price!==null&&<del>{offer.old_price}</del>}
   </div>
   {offer.saving_display!==null&&<p className="catalog-offer-card__saving">{offer.saving_display}{offer.saving_basis_label?' · '+offer.saving_basis_label:''}</p>}
   {offer.unit_price!==null&&<p className="catalog-offer-card__unit">{offer.unit_price}</p>}
   {offer.availability_message!==null&&<p className="catalog-offer-card__availability">{offer.availability_message}</p>}
   <p className="catalog-offer-card__merchant">{offer.merchant??offer.store}</p>
   <a className="catalog-offer-card__cta" href={offer.url} target="_blank" rel="sponsored noopener noreferrer">Vai all'offerta <span aria-hidden="true">↗</span></a>
  </div>
 </article>;
}
