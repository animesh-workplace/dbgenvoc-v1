/**
 * Generalized Lollipop chart controller (tabs, DOM builder, and D3 renderer)
 * for Indian OSCC ('normal'), TCGA ('disease'), and Peer-reviewed Journal ('jr') cohorts.
 * Replaces all 9 d3_{normal,disease,jr}_lolipop{1,2,3}.js files.
 */
window.__dbgenvocLollipops = window.__dbgenvocLollipops || {};

function openLollipopTab(evt, prefix, geneName) {
  var ctrl = window.__dbgenvocLollipops[prefix];
  if (!ctrl) return;
  ctrl.openTab(evt, geneName);
}

function createLollipopController(config) {
  var prefix = config.prefix;
  var arr = config.data;
  var pfam = config.pfam;
  var structure = config.structure;
  var allGenes = config.allGenes;
  var visibleGenes = config.visibleGenes;
  var diffGeneVariant = config.diffGeneVariant;
  var diffSnpLoc = config.diffSnpLoc;
  var forLabel = config.forLabel;
  var typeOfVariant = config.typeOfVariant;
  var lolipopColorScheme = config.lolipopColorScheme;
  var variantClassData = config.variantClassData;
  var showDiseaseRings = Boolean(config.showDiseaseRings);
  var renderedFlags = _.map(Array(allGenes.length), function() { return 0; });

  function renderGene(geneName) {
    var idxMatches = _.map(allGenes, function(d, i) { return d === geneName ? i : ''; }).filter(String);
    if (_.isEmpty(idxMatches)) return 0;
    var index = +idxMatches[0];

    var pfamMatches = _.map(pfam.gene, function(d, i) { return d === geneName ? i : ''; }).filter(String);
    if (_.isEmpty(pfamMatches)) {
      d3.select('#' + prefix + '_lolipop_' + geneName + ' > .loader').remove();
      d3.select('#' + prefix + '_lolipop_' + geneName).html(
        '<p>Non-annotated gene & uniprot id unavailable</p>'
      );
      return 0;
    }

    var data = structure[+pfamMatches[0]];
    var proteinLength = data.length;
    var regions = data.regions;
    var regionColor = _.uniq(_.map(regions, function(d) { return d.colour; }));
    var regionText = _.uniq(_.map(regions, function(d) { return d.text; }));
    var snpData = diffSnpLoc[index];
    renderedFlags[index] = 1;
    d3.select('#' + prefix + '_lolipop_' + geneName + ' > .loader').remove();

    var removeRows = _.map(snpData, function(d, i) {
      return d.loc > proteinLength ? i : '';
    }).filter(String);

    for (var r = 0; r < removeRows.length; r++) {
      var pos = removeRows[r] - r;
      snpData.splice(pos, 1);
      forLabel[index].splice(pos, 1);
      typeOfVariant[index].splice(pos, 1);
      lolipopColorScheme[index].splice(pos, 1);
    }

    var diseaseColorScheme = {};
    var diseasePlot = [];
    var diseaseNameLegend = [];
    var diseaseColorMap = [];

    if (showDiseaseRings) {
      var geneLoc = _.map(arr.gene, function(d, i) { return d == geneName ? i : ''; }).filter(String);
      var diseaseNames = _.sortBy(_.uniq(arr.disease));
      var diseasePalette = ['#04F757', '#FF2F80', '#9B9700', '#00C2A0', '#FA7A35', '#7900D7'];
      _.forEach(diseaseNames, function(dn, i) {
        diseaseColorScheme[dn] = diseasePalette[i % diseasePalette.length];
      });
      var proteinLoc = _.map(arr.protein_change, function(d) {
        return d.match(/\d+/g) != null ? +d.match(/\d+/g)[0] : NaN;
      });
      diseasePlot = _.map(
        _.map(snpData, function(d) { return d.loc; }),
        function(loc) {
          var matched = _.map(proteinLoc, function(d1, i) { return loc == d1 ? i : ''; }).filter(String);
          var grouped = _.groupBy(_.map(matched, function(d1) { return arr.disease[d1]; }));
          var obj = {};
          _.forEach(grouped, function(vals, key) { obj[key] = vals.length; });
          return obj;
        }
      );
      diseaseNameLegend = _.sortBy(_.uniq(_.map(geneLoc, function(d) { return arr.disease[d]; })));
      diseaseColorMap = _.map(diseasePlot, function(d) {
        return _.map(_.keys(d), function(k) { return diseaseColorScheme[k]; });
      });
    }

    var labelName = _.uniq(
      _.map(
        _.map(diffGeneVariant[index], function(d) {
          return arr.protein_change[d].length > 2
            ? +arr.protein_change[d].match(/\d+/g)[0] > proteinLength
              ? 'n'
              : d
            : 'n';
        }).filter(function(d) { return d !== 'n'; }),
        function(d) { return arr.variant_class[d]; }
      )
    );

    var Margin = { top: 50, right: 50, bottom: 50, left: 50 };
    var InnerWidth = 1344 - Margin.left - Margin.right;
    var InnerHeight = 448 - Margin.top - Margin.bottom;

    var ScaleTotal = d3.scaleLinear().domain([0, data.length]).range([0, InnerWidth]);
    var counts = _.map(snpData, function(d) { return d.count; });
    var Scaleheight = d3.scaleLinear().domain([d3.min(counts), d3.max(counts)]).range([250, 5]);
    var Scaleradius = d3.scaleLinear().domain([d3.min(counts), d3.max(counts)]).range([10, 25]);

    for (var l = 0; l < labelName.length; l++) {
      var colorIdx = _.map(variantClassData, function(d, z) {
        return d.name === labelName[l] ? z : '';
      }).filter(String);
      d3.select('#' + prefix + '_lolipop_legend_' + geneName).appendHTML(
        '<span class="badge badge-pill badge-primary mr-1" style="background-color:' +
          d3.schemeCategory10[colorIdx] +
          ';"> ' +
          labelName[l].replace(/_/g, ' ') +
          ' </span>'
      );
    }

    if (showDiseaseRings) {
      for (var dl = 0; dl < diseaseNameLegend.length; dl++) {
        d3.select('#lolipop_' + prefix + '_legend_' + geneName).appendHTML(
          '<span class="badge badge-pill badge-primary mr-1" style="background-color:' +
            diseaseColorScheme[diseaseNameLegend[dl]] +
            ';"> ' +
            diseaseNameLegend[dl] +
            ' </span>'
        );
      }
    }

    if (lolipopColorScheme[index].filter(function(d) { return d == 10; }).length > 0) {
      d3.select('#' + prefix + '_lolipop_legend_' + geneName).appendHTML(
        '<span class="badge badge-pill badge-primary mr-1" style="background-color:rgba(0,0,0,0.8);"> Mixed </span>'
      );
    }

    if (regions.length > 10) {
      $('#' + prefix + '_legend_text_' + index).css('display', 'block');
      $('#' + prefix + '_legend_text_' + index).addClass('d-flex justify-content-center');
      for (var rc = 0; rc < regionColor.length; rc++) {
        d3.select('#' + prefix + '_lolipop_label_' + geneName).appendHTML(
          '<span class="badge badge-pill badge-primary mr-1" style="background-color:' +
            regionColor[rc] +
            ';"> ' +
            regionText[rc] +
            ' </span>'
        );
      }
    }

    var svg = d3
      .select('#' + prefix + '_lolipop_' + geneName)
      .append('svg')
      .attr('preserveAspectRatio', 'xMinYMin meet')
      .attr('viewBox', '0 0 ' + (InnerWidth + Margin.left + Margin.right) + ' ' + (InnerHeight + Margin.top + Margin.bottom))
      .append('g')
      .attr('transform', 'translate(' + Margin.left + ',' + Margin.top + ')');

    var tip = d3
      .tip()
      .attr('class', 'd3-tip')
      .direction('n')
      .offset([0, -10])
      .html(function(d, i) {
        var extraRows = '';
        if (showDiseaseRings && diseasePlot[i]) {
          var sortedDiseases = _.sortBy(_.keys(diseasePlot[i]));
          var totalDis = _.sum(_.values(diseasePlot[i]));
          extraRows =
            '<tr><td>&nbsp;</td><td>&nbsp;</td></tr>' +
            _.map(sortedDiseases, function(dn) {
              return (
                '<tr><td>&nbsp;' +
                dn +
                ': </td><td> &nbsp;' +
                (diseasePlot[i][dn] / totalDis).toFixed(2) +
                '</td></tr>'
              );
            }).join('');
        }
        return (
          '<span style="margin-left: 2.5px;text-align:center;">Location: <b>' +
          d.loc +
          '</b></span></br>' +
          '<table style="margin-top: 2.5px;">' +
          '<tr><td>&nbsp;Count: </td><td> &nbsp;' +
          d.count +
          '</td></tr>' +
          '<tr><td>&nbsp;Type: </td><td> &nbsp;' +
          _.map(_.uniq(typeOfVariant[index][i]), function(v) { return v.replace(/_/g, ' '); }) +
          '</td></tr>' +
          '<tr><td>&nbsp;Variations: </td><td> &nbsp;' +
          _.uniq(_.map(forLabel[index][i], function(v) { return arr.protein_change[v]; })) +
          '</td></tr>' +
          extraRows +
          '</table>'
        );
      });

    svg.call(tip);

    svg
      .selectAll('line')
      .data(snpData)
      .enter()
      .append('line')
      .attr('x1', function(d) { return ScaleTotal(d.loc); })
      .attr('y1', InnerHeight - Margin.bottom + 15)
      .attr('x2', function(d) { return ScaleTotal(d.loc); })
      .attr('y2', function(d) { return Scaleheight(d.count); })
      .attr('stroke', 'black')
      .attr('stroke-width', 2);

    if (showDiseaseRings) {
      for (var p = 0; p < snpData.length; p++) {
        var segments = d3
          .arc()
          .innerRadius(Scaleradius(snpData[p].count))
          .outerRadius(Scaleradius(snpData[p].count) + (snpData[p].count > 2 ? 5 : 4))
          .padAngle(0.05)
          .padRadius(100)
          .cornerRadius(5);

        svg
          .append('g')
          .selectAll('path')
          .data(d3.pie()(_.values(diseasePlot[p])))
          .enter()
          .append('path')
          .attr('transform', 'translate(' + ScaleTotal(snpData[p].loc) + ',' + Scaleheight(snpData[p].count) + ')')
          .attr('fill', function(_d, i) { return diseaseColorMap[p][i]; })
          .style('opacity', 0.8)
          .attr('stroke', 'black')
          .attr('stroke-width', '0.3px')
          .attr('d', segments);
      }
    }

    svg
      .selectAll('circle')
      .data(snpData)
      .enter()
      .append('circle')
      .attr('cx', function(d) { return ScaleTotal(d.loc); })
      .attr('cy', function(d) { return Scaleheight(d.count); })
      .attr('r', function(d) { return Scaleradius(d.count); })
      .style('fill', function(_d, i) {
        return d3.schemeCategory10[lolipopColorScheme[index][i]];
      })
      .on('mouseover', tip.show)
      .on('mouseout', tip.hide)
      .style('opacity', 0.8);

    svg
      .append('rect')
      .attr('height', 20)
      .attr('width', ScaleTotal(data.length))
      .attr('x', 0)
      .attr('y', InnerHeight - Margin.bottom)
      .attr('rx', 10)
      .attr('ry', 10)
      .attr('fill', '#BABDB6');

    _.forEach(regions, function(reg) {
      var gElement = svg.append('g');
      gElement
        .append('rect')
        .attr('x', ScaleTotal(reg.aliStart))
        .attr('y', InnerHeight - Margin.bottom - 5)
        .attr('height', 30)
        .attr('width', ScaleTotal(reg.aliEnd - reg.aliStart))
        .attr('rx', 10)
        .attr('ry', 10)
        .attr('fill', reg.colour);

      if (regions.length <= 10) {
        gElement
          .append('text')
          .attr('x', ScaleTotal(reg.aliStart) + ScaleTotal(reg.aliEnd - reg.aliStart) / 2)
          .attr('y', InnerHeight - Margin.bottom + 15)
          .text(reg.text)
          .style('font', 'bold 13px sans-serif')
          .attr('text-anchor', 'middle')
          .attr('fill', '#fff');
      }
    });

    svg
      .append('g')
      .attr('transform', 'translate(0, ' + InnerHeight + ')')
      .style('font', '13px times')
      .call(d3.axisBottom(ScaleTotal).tickFormat(function(d) { return d; }));
  }

  function openTab(evt, geneName) {
    var contentTabs = document.getElementsByClassName(prefix + '-content-tab');
    for (var i = 0; i < contentTabs.length; i++) {
      contentTabs[i].style.display = 'none';
    }
    var tabLinks = document.getElementsByClassName(prefix + '-tab');
    for (var j = 0; j < tabLinks.length; j++) {
      tabLinks[j].className = tabLinks[j].className.replace(' is-active', '');
    }
    var targetEl = document.getElementById(prefix + '_' + geneName);
    if (targetEl) targetEl.style.display = 'block';
    if (evt && evt.currentTarget) evt.currentTarget.className += ' is-active';

    var idx = _.map(allGenes, function(d, k) { return d == geneName ? k : ''; }).filter(String);
    if (!_.isEmpty(idx) && renderedFlags[+idx[0]] === 0) {
      renderGene(geneName);
    }
  }

  function init() {
    for (var i = 0; i < visibleGenes.length; i++) {
      var gene = visibleGenes[i];
      d3.select('#' + prefix + '_lollipop_genes_tab').appendHTML(
        '<li onclick="openLollipopTab(event,\'' +
          prefix +
          '\',\'' +
          gene +
          '\')" class="' +
          prefix +
          '-tab tab ' +
          (i === 0 ? 'is-active' : '') +
          '" id="' +
          prefix +
          '_label_' +
          (i + 1) +
          '"><a><span class="icon is-small"><i class="fas fa-image" aria-hidden="true"></i></span><span>' +
          gene +
          '</span></a></li>'
      );

      var diseaseLegendHtml = showDiseaseRings
        ? '<br><div id="lolipop_' + prefix + '_legend_' + gene + '" class="d-flex justify-content-center"></div>'
        : '';

      d3.select('#' + prefix + '_lollipop_genes_content').appendHTML(
        '<div id="' +
          prefix +
          '_' +
          gene +
          '" class="' +
          prefix +
          '-content-tab" style="display:' +
          (i === 0 ? 'block' : 'none') +
          '">' +
          '<div id="' +
          prefix +
          '_lolipop_legend_' +
          gene +
          '" class="d-flex justify-content-center"></div>' +
          diseaseLegendHtml +
          '<div class="columns"><div class="column"><div id="' +
          prefix +
          '_lolipop_' +
          gene +
          '"><div class="loader"></div></div></div></div>' +
          '<p id="' +
          prefix +
          '_legend_text_' +
          i +
          '" style="display:none">Protein Domains</p>' +
          '<div id="' +
          prefix +
          '_lolipop_label_' +
          gene +
          '" class="d-flex justify-content-center"></div>' +
          '<br></div>'
      );
    }

    $(document).ready(function() {
      if (!_.isEmpty(visibleGenes)) {
        renderGene(visibleGenes[0]);
      }
    });
  }

  var controller = { init: init, openTab: openTab, renderGene: renderGene };
  window.__dbgenvocLollipops[prefix] = controller;
  return controller;
}

/**
 * Shared cohort chart initializer used by results.php for Indian OSCC ('normal'),
 * TCGA ('disease'), and Peer-reviewed Journal ('jr') datasets.
 */
function prepareAndInitLollipop(config) {
  var prefix = config.prefix;
  var data = config.data;
  var pfam = config.pfam;
  var showDiseaseRings = Boolean(config.showDiseaseRings);

  var parsedStructures = _.map(pfam.Structure || [], function(d) {
    return JSON.parse(
      d
        .split("'")
        .join('"')
        .split('None')
        .join('null')
        .split('False')
        .join('null')
        .split('True')
        .join('null')
    )[0];
  });

  var allGenes = _.uniq(_.map(data.gene, function(d) { return d; }));
  var totalEntries = data.variant_type.length;
  var frequency = _.orderBy(
    _.map(_.groupBy(data.gene), function(d) { return { gene: d[0], count: d.length }; }),
    'count',
    'desc'
  );
  var frequencyGeneNames = _.map(frequency, function(d) { return d.gene; });
  var frequencyColorScheme = buildGeneColorScheme(data.gene, totalEntries);

  if (frequencyGeneNames.length > 1) {
    for (var fi = 0; fi < frequencyGeneNames.length; fi++) {
      d3.select('#' + prefix + '_gene_color').appendHTML(
        '<span class="badge badge-pill badge-primary mr-1 ' +
          (fi > 13 ? 'has-text-dark' : 'has-text-white') +
          '" style="background-color:' +
          frequencyColorScheme[frequencyGeneNames[fi]] +
          ';"> ' +
          frequencyGeneNames[fi] +
          ' </span>'
      );
    }
  }

  var variantClassData = _.orderBy(
    _.values(_.groupBy(data.variant_class)).map(function(d) {
      return { name: d[0], count: d.length };
    }),
    'count',
    'desc'
  );

  var diffSnpLoc = [];
  var lolipopRemove = [];
  var diffGeneVariant = [];

  for (var i = 0; i < allGenes.length; i++) {
    var geneName = allGenes[i];
    var geneIndices = _.map(data.gene, function(e, z) { return e === geneName ? z : ''; }).filter(String);
    var snpLocs = _.orderBy(
      _.map(
        _.groupBy(
          _.map(geneIndices, function(p) {
            return data.protein_change[p].match(/\d+/g) == null
              ? NaN
              : +data.protein_change[p].match(/\d+/g)[0];
          })
        ),
        function(d) { return { loc: d[0], count: d.length }; }
      ),
      'count',
      'desc'
    );
    _.remove(snpLocs, function(d) { return _.isNaN(d.loc); });
    diffSnpLoc[i] = snpLocs;
    lolipopRemove[i] = _.isEmpty(snpLocs) ? 1 : 0;
    diffGeneVariant[i] = geneIndices;
  }

  var snpNum = _.map(data.protein_change, function(d) {
    return d.match(/\d+/g) == null ? 'nothing' : +d.match(/\d+/g)[0];
  });
  var forLabel = _.map(diffSnpLoc, function(d) {
    return _.map(d, function(d1) {
      return _.map(snpNum, function(d2, idx) { return d2 == d1.loc ? idx : ''; }).filter(String);
    });
  });
  var typeOfVariant = _.map(forLabel, function(d) {
    return _.map(d, function(d1) {
      return _.map(d1, function(d2) { return data.variant_class[d2]; });
    });
  });
  var lolipopColorScheme = _.map(typeOfVariant, function(d) {
    return _.map(d, function(d1) {
      return _.uniq(d1).length > 1
        ? 10
        : +_.map(variantClassData, function(d2, idx) {
            return d2.name === d1[0] ? idx : '';
          }).filter(String);
    });
  });
  var visibleGenes = _.map(lolipopRemove, function(removed, idx) {
    return removed ? '' : allGenes[idx];
  }).filter(String);

  createLollipopController({
    prefix: prefix,
    data: data,
    pfam: pfam,
    structure: parsedStructures,
    allGenes: allGenes,
    visibleGenes: visibleGenes,
    diffGeneVariant: diffGeneVariant,
    diffSnpLoc: diffSnpLoc,
    forLabel: forLabel,
    typeOfVariant: typeOfVariant,
    lolipopColorScheme: lolipopColorScheme,
    variantClassData: variantClassData,
    showDiseaseRings: showDiseaseRings
  }).init();
}
