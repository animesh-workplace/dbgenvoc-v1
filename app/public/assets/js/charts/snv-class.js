/**
 * Generalized SNV Class bar chart renderer for Indian OSCC, TCGA, and Journal cohorts.
 * Replaces d3_snv_class_new_updated.js, d3_disease_snv_class_updated.js, and d3_jr_snv_class_updated.js.
 */
function renderSnvClassChart(arr, options) {
  var selector = options.selector;
  var groupBy = options.groupBy || 'gene';
  var totalEntries = arr.variant_type.length;
  var frequencyColorScheme = buildGeneColorScheme(arr.gene, totalEntries);
  var genesName = _.uniq(_.map(arr.gene, function(d) { return d; }));
  var snvNames = [
    'C>T', 'G>A', 'C>A', 'G>T', 'C>G', 'G>C',
    'T>A', 'A>T', 'T>C', 'A>G', 'T>G', 'A>C'
  ];

  var snvIndex = arr.variant_type
    .map(function(d, i) { return d == 'SNP' ? i : ''; })
    .filter(String);
  var onlySnvData = _.map(snvIndex, function(d) {
    return arr.genome_change[d].substring(
      arr.genome_change[d].length - 3,
      arr.genome_change[d].length
    );
  });

  var sortedGeneName = _.map(snvNames, function(snv) {
    return _.orderBy(
      _.map(
        _.groupBy(
          _.map(
            _.map(onlySnvData, function(d, i) { return d == snv ? i : ''; }).filter(String),
            function(d) { return arr.gene[snvIndex[d]]; }
          )
        ),
        function(d) { return { gene: d[0], count: d.length }; }
      ),
      'count',
      'desc'
    );
  });

  function buildDiagonalMatrix(rows) {
    return _.map(rows, function(_row, i) {
      var copy = _.cloneDeep(rows);
      for (var j = 0; j < rows.length; j++) {
        if (i !== j) {
          for (var k = 0; k < genesName.length; k++) {
            copy[j][genesName[k]] = 0;
          }
        }
      }
      return copy;
    });
  }

  function plotSnvSvg(diffSnvClass2, diffSnvClass3, count, title, svgHeight, maxVal) {
    var Margin = { top: 30, right: 20, bottom: 40, left: 50 };
    var InnerWidth = 432 - Margin.left - Margin.right;
    var InnerHeight = svgHeight - Margin.top - Margin.bottom;

    var yToPer = d3.scaleLinear().domain([0, Math.max(1, count)]).range([0, 100]);
    var yMax = Math.max(10, Math.ceil(yToPer(maxVal || 0) / 10) * 10);
    var yPerToAxis = d3.scaleLinear().domain([0, yMax]).rangeRound([InnerHeight, 0]);
    var xAxis = d3.scaleBand().domain(snvNames).rangeRound([0, InnerWidth]).padding(0.1);
    var xHeight = d3.scaleLinear().domain([0, snvNames.length + 1.5]).rangeRound([0, InnerWidth]);

    var svg = d3
      .select(selector)
      .append('svg')
      .attr('preserveAspectRatio', 'xMinYMin meet')
      .attr('viewBox', '0 0 432 ' + svgHeight)
      .append('g')
      .attr('transform', 'translate(' + Margin.left + ', ' + Margin.top + ')');

    svg
      .append('text')
      .attr('x', InnerWidth / 2)
      .attr('y', -Margin.top / 2)
      .attr('text-anchor', 'middle')
      .style('font', 'bold 18px times')
      .text(title);

    svg
      .append('text')
      .attr('x', -Margin.left / 2 - 10)
      .attr('y', InnerHeight / 2)
      .attr('text-anchor', 'middle')
      .style('font', 'bold 15px times')
      .text('% ↑');

    var stackValue = [];
    for (var ii = 0; ii < diffSnvClass2.length; ii++) {
      var sortedGenesList = _.map(sortedGeneName[ii], function(d) { return d.gene; });
      var stack = d3.stack().keys(sortedGenesList);
      stackValue[ii] = stack(diffSnvClass3[ii]);

      var tip = d3
        .tip()
        .attr('class', 'd3-tip')
        .direction('n')
        .offset([-10, 0])
        .html(function(d, i) {
          var content = "<span style='margin-left: 2.5px;'><b>" + snvNames[i] + '</b></span><br>';
          var xx0 = _.map(stackValue[i], function(a) { return a[i][0]; });
          var xx1 = _.map(stackValue[i], function(a) { return a[i][1]; });
          var tooltipGenes = _.map(sortedGeneName[i], function(g) { return g.gene; });
          var matchIdx = _.intersection(
            _.map(xx1, function(a, b) { return a === d[1] ? b : ''; }),
            _.map(xx0, function(a, b) { return a === d[0] ? b : ''; })
          ).filter(String);
          content +=
            '<table style="margin-top: 2.5px;">' +
            '<tr><td>&nbsp;Gene Name: </td><td style="text-align: center"> &nbsp;' +
            tooltipGenes[matchIdx] +
            '</td></tr>' +
            '<tr><td>&nbsp;Count: </td><td style="text-align: center"> &nbsp;' +
            (d[1] - d[0]) +
            '</td></tr>' +
            '<tr><td>&nbsp;Total Count: </td><td style="text-align: center"> &nbsp;' +
            count +
            '</td></tr></table>';
          return content;
        });
      svg.call(tip);

      var group = svg.append('g');
      var series = group.selectAll('g').data(stackValue[ii]).enter().append('g');
      if (genesName.length > 1) {
        series.style('fill', function(_d, i) {
          return frequencyColorScheme[sortedGenesList[i]];
        });
      }

      var rects = series
        .selectAll('rect')
        .data(function(d) { return d; })
        .enter()
        .append('rect')
        .attr('width', xHeight(1))
        .attr('x', xAxis(snvNames[ii]))
        .attr('y', yPerToAxis(0))
        .attr('height', 0)
        .on('mouseover', tip.show)
        .on('mouseout', tip.hide);

      if (genesName.length <= 1) {
        rects.style('fill', function(_d, i) {
          return d3.schemeCategory10[i % 10];
        });
      }

      rects
        .transition()
        .delay(100)
        .duration(1000)
        .ease(d3.easePolyOut)
        .attr('y', function(d) { return yPerToAxis(yToPer(d[1])); })
        .attr('height', function(d) {
          return yPerToAxis(yToPer(d[0])) - yPerToAxis(yToPer(d[1]));
        });
    }

    svg
      .append('g')
      .attr('transform', 'translate(0, ' + InnerHeight + ')')
      .style('font', '13px times')
      .call(d3.axisBottom(xAxis));

    svg
      .append('g')
      .style('font', '13px times')
      .call(
        d3.axisLeft(yPerToAxis).tickFormat(function(d, i) {
          return i % 2 === 0 ? d : '';
        })
      );
  }

  if (groupBy === 'disease') {
    var diseaseName = _.sortBy(_.uniq(arr.disease));
    var diseaseData = _.orderBy(
      _.map(_.groupBy(arr.disease), function(d) { return { name: d[0], count: d.length }; }),
      'name',
      'asc'
    );
    var snvClassLoc = _.map(snvNames, function(snv) {
      return _.map(onlySnvData, function(d, i) { return d == snv ? i : ''; }).filter(String);
    });

    var snvDiseaseClass = _.map(snvNames, function(_snv, k) {
      var perDisease = _.map(diseaseName, function(dis) {
        var counts = _.assign.apply(
          _,
          [{}].concat(
            _.map(
              _.groupBy(
                _.map(
                  _.map(snvClassLoc[k], function(d1) {
                    return arr.disease[snvIndex[d1]] == dis ? snvIndex[d1] : '';
                  }).filter(String),
                  function(d1) { return arr.gene[d1]; }
                )
              ),
              function(d1) {
                var obj = {};
                obj[d1[0]] = d1.length;
                return obj;
              }
            )
          )
        );
        _.forEach(genesName, function(g) {
          if (typeof counts[g] === 'undefined') counts[g] = 0;
        });
        return counts;
      });
      return perDisease;
    });

    for (var z = 0; z < diseaseName.length; z++) {
      var diff2 = _.map(snvDiseaseClass, function(d) { return d[z]; });
      var diff3 = buildDiagonalMatrix(diff2);
      var maxVal = _.max(_.map(diff2, function(d) { return _.sum(_.values(d)); }));
      plotSnvSvg(diff2, diff3, diseaseData[z].count, 'SNV Class (' + diseaseName[z] + ')', 216, maxVal);
    }
  } else {
    var diffByGene = _.map(genesName, function(gene) {
      var geneSnvs = _.map(
        _.map(
          _.map(snvIndex, function(l) { return arr.gene[l]; }),
          function(e, z) { return e === gene ? z : ''; }
        ).filter(String),
        function(p) { return onlySnvData[p]; }
      );
      var counts = _.assign.apply(
        _,
        [{}].concat(
          _.map(_.groupBy(geneSnvs), function(d) {
            var obj = {};
            obj[d[0]] = d.length;
            return obj;
          })
        )
      );
      _.forEach(snvNames, function(snv) {
        if (typeof counts[snv] === 'undefined') counts[snv] = 0;
      });
      return counts;
    });

    var diff2Gene = _.map(snvNames, function(snv) {
      var row = {};
      _.forEach(genesName, function(gene, idx) {
        row[gene] = diffByGene[idx][snv];
      });
      return row;
    });

    var diff3Gene = buildDiagonalMatrix(diff2Gene);
    var snvMax = _.max(_.map(diff2Gene, function(d) { return _.sum(_.values(d)); }));
    plotSnvSvg(diff2Gene, diff3Gene, totalEntries, 'SNV Class', 432, snvMax);
  }
}
