import EmptyItem from "../../images/emptyItem.png";
import { championIcon, itemIcon, spellIcon } from "../../lib/ddragon";
import { formatThousands, kdaRatio } from "../../lib/format";
import type { Participant } from "../../lib/types";
import "./index.css";

type ChampscoreProps = {
  participant: Participant;
  version: string;
  /** Highest damage of the game, for the damage bar. */
  maxDamage: number;
  highlighted: boolean;
};

/** One player row of the scoreboard. */
const Champscore = ({ participant: p, version, maxDamage, highlighted }: ChampscoreProps) => {
  const damage = p.totalDamageDealtToChampions ?? p.totalDamageDealt;
  const cs = p.totalMinionsKilled + (p.neutralMinionsKilled ?? 0);
  const items = [p.item0, p.item1, p.item2, p.item3, p.item4, p.item5, p.item6];
  const [gameName, tag] = p.summonerName.split("#");

  return (
    <div className={`container-score${highlighted ? " me" : ""}`}>
      <div className="summonerinfo">
        <div className="relat">
          <img className="imgChamp" src={championIcon(version, p.championName)} alt={p.championName} />
          <span className="level">{p.champLevel}</span>
        </div>
        <div className="summonerspells">
          {[p.summoner1Id, p.summoner2Id].map((id, index) => {
            const src = spellIcon(version, id);
            return src ? (
              <img className="imgSpell" src={src} alt="" key={index} />
            ) : (
              <span className="imgSpell" key={index} />
            );
          })}
        </div>
        <div className="SummonerName">
          <span title={p.summonerName}>{gameName}</span>
          {tag && <span className="muted">#{tag}</span>}
        </div>
      </div>
      <div className="kda">
        <strong>
          {p.kills} / <span className="red">{p.deaths}</span> / {p.assists}
        </strong>
        <span className="muted">{kdaRatio(p.kills, p.deaths, p.assists)}</span>
      </div>
      <div className="damageandcs">
        <span title="Dégâts aux champions">{formatThousands(damage)}</span>
        <span className="DamageBar">
          <span style={{ width: (maxDamage > 0 ? (damage / maxDamage) * 100 : 0) + "%" }} />
        </span>
        <span className="muted">
          {cs} CS · {formatThousands(p.goldEarned)} or
        </span>
      </div>
      <div className="items">
        {items.map((item, index) => (
          <img
            className={"imgItem" + (index === 6 ? " trinket" : "")}
            src={item ? itemIcon(version, item) : EmptyItem}
            alt=""
            key={index}
          />
        ))}
      </div>
    </div>
  );
};

export default Champscore;
